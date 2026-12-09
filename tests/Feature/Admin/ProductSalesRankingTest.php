<?php

use App\Models\AdminUser;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\ProductSalesRanking;

beforeEach(function () {
    $this->actingAs(AdminUser::create([
        'full_name' => 'Ranking Test Admin', 'email' => 'ranking@example.test',
        'password_hash' => bcrypt('test-password'), 'role' => 'admin',
    ]), 'admin');
});

test('product ranking combines paid online and walk-in quantities without counting cancelled or unpaid orders', function () {
    $category = Category::create(['name' => 'Meals']);
    $meal = Product::create(['category_id' => $category->category_id, 'name' => 'Ranking meal', 'base_price' => 85, 'is_available' => true]);
    $other = Product::create(['category_id' => $category->category_id, 'name' => 'Other meal', 'base_price' => 85, 'is_available' => true]);
    $day = now()->startOfDay()->addHour();
    $sale = function ($product, $qty, $type, $status, $paymentStatus, $date, $duplicate = false) {
        $order = Order::create(['order_type' => $type, 'order_date' => $date, 'total_amount' => 85 * $qty, 'order_status' => $status]);
        $order->items()->create(['product_id' => $product->product_id, 'quantity' => $qty, 'unit_price' => 85, 'subtotal' => 85 * $qty]);
        $payment = ['order_id' => $order->order_id, 'payment_method' => $type === 'Walk-in' ? 'Cash' : 'GCash', 'payment_status' => $paymentStatus, 'payment_date' => $paymentStatus === 'Paid' ? $date : null];
        Payment::create($payment);
        if ($duplicate) Payment::create($payment);
    };
    $sale($meal, 10, 'Delivery', 'Delivered', 'Paid', $day, true);
    $sale($meal, 15, 'Walk-in', 'Delivered', 'Paid', $day);
    $sale($meal, 4, 'Walk-in', 'Preparing', 'Paid', $day);
    $sale($meal, 100, 'Delivery', 'Cancelled', 'Paid', $day);
    $sale($meal, 100, 'Delivery', 'Preparing', 'Pending', $day);
    $sale($meal, 2, 'Walk-in', 'Delivered', 'Paid', $day->copy()->subDays(40));
    $sale($other, 7, 'Delivery', 'Preparing', 'Paid', $day);

    $ranking = app(ProductSalesRanking::class);
    $all = $ranking->top(5);
    expect($all->first()->name)->toBe('Ranking meal')->and((int)$all->first()->units_sold)->toBe(31);
    $period = $ranking->top(6, $day->copy()->startOfDay(), $day->copy()->endOfDay());
    expect((int)$period->first()->units_sold)->toBe(29)
        ->and((float)$period->first()->product_value)->toBe(2465.0)
        ->and((int)$period->last()->units_sold)->toBe(7);
    $dashboard = $this->get(route('admin.dashboard', ['period' => '30']))->assertOk();
    expect((int) $dashboard->viewData('topProducts')->first()->units_sold)->toBe(29);
    $report = $this->get(route('admin.reports.index', ['period' => 'custom', 'from' => $day->toDateString(), 'to' => $day->toDateString()]))->assertOk();
    expect((int)$report->viewData('topProducts')->first()->units_sold)->toBe(29);
});
