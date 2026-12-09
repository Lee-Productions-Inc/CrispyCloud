<?php

use App\Models\AdminUser;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = AdminUser::create(['full_name' => 'Review Admin', 'email' => 'review@example.test', 'password_hash' => bcrypt('test-password'), 'role' => 'admin']);
    $this->customer = User::create(['full_name' => 'Review Customer', 'email' => 'review-customer@example.test', 'password_hash' => bcrypt('test-password')]);
    $this->order = Order::create(['customer_id' => $this->customer->user_id, 'order_type' => 'Delivery', 'order_date' => now(), 'total_amount' => 85, 'order_status' => 'Preparing']);
    Payment::create(['order_id' => $this->order->order_id, 'payment_method' => 'GCash', 'payment_status' => 'Paid', 'payment_date' => now()]);
    Delivery::create(['order_id' => $this->order->order_id, 'tracking_status' => 'Preparing']);
    $this->actingAs($this->customer, 'web')->patch(route('customer.orders.cancel', $this->order->order_id), ['reason' => 'other', 'other_reason' => 'Please cancel my duplicate order'])->assertRedirect();
    auth()->guard('web')->logout();
    $this->actingAs($this->admin, 'admin');
});

test('pending requests block normal status updates and can be approved only once', function () {
    foreach (['Delivered', 'Cancelled'] as $status) {
        $this->patch(route('admin.orders.status', $this->order->order_id), ['current_status' => 'Preparing', 'order_status' => $status])->assertSessionHasErrors('order_status');
    }
    $url = route('admin.orders.cancellation.update', $this->order->order_id);
    $this->patch($url, ['decision' => 'Approved'])->assertRedirect(route('admin.orders.show', $this->order->order_id));
    $record = $this->order->fresh();
    expect($record->order_status)->toBe('Cancelled');
    expect($record->delivery->tracking_status)->toBe('Cancelled');
    expect($record->payment->payment_status)->toBe('Paid');
    expect($record->cancellation_request_status)->toBe('Approved');
    expect($record->cancellation_resolved_at)->not->toBeNull();
    expect(DB::table('order_stock_deductions')->where('order_id', $record->order_id)->exists())->toBeFalse();
    $this->patch($url, ['decision' => 'Declined'])->assertSessionHasErrors('decision');
});

test('declining leaves order Preparing and retains reason and decision', function () {
    $this->patch(route('admin.orders.cancellation.update', $this->order->order_id), ['decision' => 'Declined'])->assertRedirect();
    $record = $this->order->fresh();
    expect($record->order_status)->toBe('Preparing');
    expect($record->cancellation_request_status)->toBe('Declined');
    expect($record->cancellation_reason)->toBe('Please cancel my duplicate order');
    expect($record->delivery->tracking_status)->toBe('Preparing');
    expect($record->cancellation_resolved_at)->not->toBeNull();
});

test('request is first in the queue and visible in cancellation filter', function () {
    Order::create(['customer_id' => $this->customer->user_id, 'order_type' => 'Delivery', 'order_date' => now()->subDay(), 'total_amount' => 85, 'order_status' => 'Preparing']);
    $response = $this->get(route('admin.orders.index'))->assertOk()->assertSee('Cancellation requested');
    expect($response->viewData('orders')->first()->order_id)->toBe($this->order->order_id);
    $this->get(route('admin.orders.index', ['status' => 'cancellation']))->assertOk()->assertSee('Cancellation requested');
    $this->get(route('admin.orders.show', $this->order->order_id))->assertOk()->assertSee('Please cancel my duplicate order');
});

test('customers cannot resolve admin requests', function () {
    auth()->guard('admin')->logout();
    $this->actingAs($this->customer, 'web')->patch(route('admin.orders.cancellation.update', $this->order->order_id), ['decision' => 'Approved'])->assertRedirect();
    expect($this->order->fresh()->cancellation_request_status)->toBe('Pending');
});
