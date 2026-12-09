<?php

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(AdminUser::create([
        'full_name' => 'Sales Trend Admin', 'email' => 'trend@example.test',
        'password_hash' => bcrypt('test-password'), 'role' => 'admin',
    ]), 'admin');
});

test('dashboard trend uses paid dates and counts each non-cancelled order once', function () {
    $this->travelTo(\Carbon\Carbon::parse('2026-12-04 12:00:00'));
    $today = now()->startOfDay();
    $yesterday = $today->copy()->subDay();
    $customer = User::create(['full_name' => 'Trend Test Customer', 'email' => 'trend-customer@example.test', 'password_hash' => bcrypt('test-password')]);
    $sale = function ($type, $status, $method, $paymentStatus, $amount, $ordered, $paidAt) use ($customer) {
        $order = Order::create([
            'customer_id' => $type === 'Delivery' ? $customer->getKey() : null,
            'order_type' => $type, 'order_status' => $status,
            'order_date' => $ordered, 'total_amount' => $amount,
        ]);
        Payment::create([
            'order_id' => $order->order_id, 'payment_method' => $method,
            'payment_status' => $paymentStatus, 'payment_date' => $paidAt,
        ]);
        return $order;
    };
    $order = $sale('Delivery', 'Delivered', 'COD', 'Paid', 130, $yesterday, $today);
    $sale('Delivery', 'Preparing', 'GCash', 'Paid', 100, $today, $today);
    $sale('Walk-in', 'Delivered', 'Cash', 'Paid', 85, $yesterday, $yesterday);
    $sale('Walk-in', 'Preparing', 'GCash', 'Paid', 115, $today, $today);
    $sale('Delivery', 'Cancelled', 'GCash', 'Paid', 900, $today, $today);
    $sale('Delivery', 'Preparing', 'COD', 'Pending', 500, $today, null);
    $sale('Walk-in', 'Delivered', 'Cash', 'Paid', 700, $today->copy()->subDays(7), $today->copy()->subDays(7));
    Payment::create(['order_id' => $order->order_id, 'payment_method' => 'COD', 'payment_status' => 'Paid', 'payment_date' => $today]);

    $response = $this->get(route('admin.dashboard', ['period' => '7']))->assertOk()->assertSee('Sales trend');
    $days = $response->viewData('dailyValues');
    expect(count($days))->toBe(7)
        ->and(array_column($days, 'value'))->toBe([0.0, 0.0, 0.0, 0.0, 0.0, 85.0, 345.0])
        ->and((float) $response->viewData('periodSales'))->toBe(430.0)
        ->and((float) $response->viewData('paidSales'))->toBe(430.0);
    // A second paid record on a different date must not move the sale to another period.
    Payment::create(['order_id' => $order->order_id, 'payment_method' => 'COD', 'payment_status' => 'Paid', 'payment_date' => $today->copy()->addDay()]);
    $report = $this->get(route('admin.reports.index', ['period' => '7']))->assertOk();
    expect((float) $report->viewData('paidSales'))->toBe(430.0);
    $month = $this->get(route('admin.dashboard'))->assertOk();
    expect(count($month->viewData('dailyValues')))->toBe(4)
        ->and($month->viewData('period'))->toBe('month')
        ->and((float) $month->viewData('paidSales'))->toBe(430.0)
        ->and((float) $month->viewData('paidSales'))->toBe((float) $month->viewData('periodSales'));
    $long = $this->get(route('admin.dashboard', ['period' => '30']))->assertOk();
    expect(count($long->viewData('dailyValues')))->toBe(30)
        ->and((float) $long->viewData('paidSales'))->toBe(1130.0)
        ->and((float) $long->viewData('periodSales'))->toBe(1130.0);
});

test('dashboard trend has seven zero values when no payments exist', function () {
    $response = $this->get(route('admin.dashboard', ['period' => '7']))->assertOk();
    expect(array_column($response->viewData('dailyValues'), 'value'))->toBe(array_fill(0, 7, 0.0))
        ->and((float) $response->viewData('periodSales'))->toBe(0.0)
        ->and($response->viewData('maxValue'))->toBeGreaterThan(0);
});
