<?php

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $admin = AdminUser::create([
        'full_name' => 'Test Administrator',
        'email' => 'test-admin@example.test',
        'password_hash' => bcrypt('test-password'),
        'role' => 'admin',
    ]);
    $this->actingAs($admin, 'admin');
});

test('new database orders default to Preparing while their payments may remain Pending', function () {
    $order = Order::create([
        'order_date' => now(),
        'total_amount' => 150,
        'order_type' => 'Delivery',
        // No status passed: the database default must be Preparing.
    ]);
    Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'GCash',
        'payment_status' => 'Pending',
    ]);

    expect($order->fresh()->order_status)->toBe('Preparing');
    expect($order->payment->payment_status)->toBe('Pending');
});

test('manually verifying a GCash payment does not advance the order status', function () {
    $order = Order::create([
        'order_date' => now(), 'total_amount' => 250,
        'order_type' => 'Delivery', 'order_status' => 'Preparing',
    ]);
    Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'GCash',
        'payment_status' => 'Pending',
    ]);

    $this->patch(route('admin.orders.payment.paid', $order->order_id))->assertRedirect(route('admin.orders.show', $order->order_id));

    expect($order->fresh()->order_status)->toBe('Preparing');
    expect($order->fresh()->payment->payment_status)->toBe('Paid');
    expect($order->fresh()->payment->payment_date)->not()->toBeNull();
});

test('COD cannot be marked paid before Delivered', function () {
    $order = Order::create([
        'order_date' => now(), 'total_amount' => 125,
        'order_type' => 'Delivery', 'order_status' => 'Preparing',
    ]);
    Payment::create([
        'order_id' => $order->order_id,
        'payment_method' => 'COD',
        'payment_status' => 'Pending',
    ]);

    $this->from(route('admin.orders.show', $order->order_id))
        ->patch(route('admin.orders.payment.paid', $order->order_id))->assertSessionHasErrors('payment');

    expect($order->fresh()->payment->payment_status)->toBe('Pending');
});

test('finance navigation excludes capital and old capital page redirects to reports', function () {
    $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Business Capital')->assertDontSee('Capital added');
    $this->get('/admin/business-capital')->assertRedirect('/admin/sales-reports');
});

test('order details use one paid action without a payment checkbox', function () {
    $order = Order::create([
        'order_date' => now(), 'total_amount' => 150, 'order_type' => 'Delivery',
        'order_status' => 'Delivered',
    ]);
    Payment::create([
        'order_id' => $order->order_id, 'payment_method' => 'COD', 'payment_status' => 'Pending',
    ]);
    $this->get(route('admin.orders.show', $order->order_id))
        ->assertOk()->assertSee('Mark as paid')->assertDontSee('verified-payment');
});

test('recipe mapping only exposes products, not addons or removals', function () {
    $this->get(route('admin.inventory.recipes.index'))->assertOk()
        ->assertSee('Choose a product')->assertDontSee('Removed Ingredients');
    expect(\Illuminate\Support\Facades\Route::has('admin.inventory.recipes.addons.update'))->toBeFalse();
    expect(\Illuminate\Support\Facades\Route::has('admin.inventory.recipes.components.update'))->toBeFalse();
    $this->get(route('admin.inventory.recipes.index', ['type' => 'addon']))
        ->assertRedirect(route('admin.inventory.recipes.index')); 
});


test('retired spending routes are unavailable and historical records stay intact', function () {
    expect(\Illuminate\Support\Facades\Route::has('admin.reports.expenses.store'))->toBeFalse();
    expect(\Illuminate\Support\Facades\Route::has('admin.reports.expenses.void'))->toBeFalse();
    expect(\Illuminate\Support\Facades\Schema::hasTable('business_expenses'))->toBeTrue();
    $this->get(route('admin.reports.index'))->assertOk()->assertDontSee('Record spending');
});
