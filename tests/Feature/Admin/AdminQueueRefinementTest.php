<?php

use App\Models\AdminUser;
use App\Models\Ingredient;
use App\Models\Order;
use App\Support\IngredientCost;

beforeEach(function () {
    $this->actingAs(AdminUser::create([
        'full_name' => 'Queue Test Admin', 'email' => 'queue@example.test',
        'password_hash' => bcrypt('test-password'), 'role' => 'admin',
    ]), 'admin');
});

function queueFixture(string $type, string $status, int $minutesAgo): Order
{
    return Order::create(['order_type' => $type, 'order_date' => now()->subMinutes($minutesAgo),
        'total_amount' => 85, 'order_status' => $status]);
}

test('active online orders are prioritized across pagination', function () {
    $old = queueFixture('Delivery', 'Preparing', 30);
    $new = queueFixture('Delivery', 'Preparing', 10);
    for ($i = 0; $i < 15; $i++) { queueFixture('Delivery', 'Delivered', 0); }
    $response = $this->get(route('admin.orders.index'))->assertOk();
    expect($response->viewData('orders')->getCollection()->pluck('order_id')->take(2)->all())->toBe([$old->order_id, $new->order_id]);
    $filtered = $this->get(route('admin.orders.index', ['status' => 'Delivered']))->assertOk();
    expect($filtered->viewData('orders')->getCollection()->pluck('order_status')->unique()->values()->all())->toBe(['Delivered']);
});

test('walk-in queue prioritizes waiting sales before limit and pagination', function () {
    $old = queueFixture('Walk-in', 'Preparing', 30);
    $new = queueFixture('Walk-in', 'Preparing', 10);
    for ($i = 0; $i < 16; $i++) { queueFixture('Walk-in', 'Delivered', 0); }
    $response = $this->get(route('admin.pos.index'))->assertOk();
    expect($response->viewData('recent')->pluck('order_id')->take(2)->all())->toBe([$old->order_id, $new->order_id]);
    $response = $this->get(route('admin.pos.history'))->assertOk();
    expect($response->viewData('orders')->getCollection()->pluck('order_id')->take(2)->all())->toBe([$old->order_id, $new->order_id]);
});

test('ingredient form shows valid two decimal threshold and retains meaningful cost precision', function () {
    $ingredient = Ingredient::create(['ingredient_name' => 'Test flour', 'current_stock' => 10,
        'unit_of_measure' => 'kg', 'reorder_level' => '4.000', 'unit_cost' => '0.1234']);
    $this->get(route('admin.inventory.edit', $ingredient->ingredient_id))->assertOk()
        ->assertSee('value="4.00"', false)->assertSee('value="0.1234"', false);
    expect(IngredientCost::formatUnitCost('360.0000', false))->toBe('360.00')
        ->and(IngredientCost::formatUnitCost('0.1230', false))->toBe('0.123')
        ->and(IngredientCost::formatUnitCost(null, false))->toBe('');
});
