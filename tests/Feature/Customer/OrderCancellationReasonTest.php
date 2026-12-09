<?php

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

beforeEach(function () {
    $this->customer = User::create([
        'full_name' => 'Test Customer', 'email' => 'cancel-test@example.test',
        'password_hash' => bcrypt('test-password'),
    ]);
    $this->actingAs($this->customer, 'web');
    $this->order = Order::create([
        'customer_id' => $this->customer->user_id, 'order_date' => now(),
        'total_amount' => 85, 'order_type' => 'Delivery', 'order_status' => 'Preparing',
    ]);
    Payment::create(['order_id' => $this->order->order_id, 'payment_method' => 'COD', 'payment_status' => 'Pending']);
    Delivery::create(['order_id' => $this->order->order_id, 'tracking_status' => 'Preparing']);
});

test('COD cancellation requires an allowed reason and validates Other', function () {
    foreach ([[], ['reason' => 'bogus'], ['reason' => 'other'], ['reason' => 'other', 'other_reason' => 'ab'], ['reason' => 'other', 'other_reason' => str_repeat('a',251)]] as $data) {
        $this->patch(route('customer.orders.cancel', $this->order->order_id), $data)->assertSessionHasErrors('cancel');
        expect($this->order->fresh()->order_status)->toBe('Preparing');
    }
    $this->patch(route('customer.orders.cancel', $this->order->order_id), ['reason' => 'other', 'other_reason' => 'Need to change my meal'])
        ->assertRedirect(route('customer.orders.index', ['filter' => 'past']));
    expect($this->order->fresh()->order_status)->toBe('Cancelled');
    expect($this->order->fresh()->cancellation_reason)->toBe('Need to change my meal');
    expect($this->order->fresh()->cancellation_request_status)->toBe('Approved');
    expect($this->order->fresh()->delivery->tracking_status)->toBe('Cancelled');
    expect($this->order->fresh()->payment->payment_status)->toBe('Pending');
});

test('paid GCash submits a request without cancellation, and duplicate submissions fail', function () {
    $this->order->payment()->update(['payment_method' => 'GCash', 'payment_status' => 'Paid']);
    $url = route('customer.orders.cancel', $this->order->order_id);
    $this->patch($url, ['reason' => 'changed_mind'])->assertRedirect(route('customer.orders.index', ['filter' => 'active']));
    $record = $this->order->fresh();
    expect($record->order_status)->toBe('Preparing');
    expect($record->cancellation_request_status)->toBe('Pending');
    expect($record->cancellation_reason)->toBe('Changed my mind');
    expect($record->cancellation_requested_at)->not->toBeNull();
    expect($record->cancellation_resolved_at)->toBeNull();
    expect($record->delivery->tracking_status)->toBe('Preparing');
    expect($record->payment->payment_status)->toBe('Paid');
    $this->patch($url, ['reason' => 'wrong_item'])->assertSessionHasErrors('cancel');
    expect($this->order->fresh()->cancellation_reason)->toBe('Changed my mind');
});

test('unpaid GCash is not eligible', function () {
    $this->order->payment()->update(['payment_method' => 'GCash', 'payment_status' => 'Pending']);
    $this->patch(route('customer.orders.cancel', $this->order->order_id), ['reason' => 'changed_mind'])->assertSessionHasErrors('cancel');
    expect($this->order->fresh()->cancellation_request_status)->toBeNull();
});

test('another customer cannot cancel an order they do not own', function () {
    $other = User::create(['full_name' => 'Other Customer', 'email' => 'other-cancel@example.test', 'password_hash' => bcrypt('test-password')]);
    $this->actingAs($other, 'web')->patch(route('customer.orders.cancel', $this->order->order_id), ['reason' => 'changed_mind'])->assertNotFound();
    expect($this->order->fresh()->order_status)->toBe('Preparing');
});

test('completed orders cannot be cancelled directly', function () {
    $this->order->update(['order_status' => 'Delivered']);
    $this->patch(route('customer.orders.cancel', $this->order->order_id), ['reason' => 'wrong_item'])->assertSessionHasErrors('cancel');
    expect($this->order->fresh()->order_status)->toBe('Delivered');
});
