<?php

use App\Models\AdminUser;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\IngredientRecipe;
use App\Models\InventoryLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\IngredientSalesSummary;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->costAdmin = AdminUser::create([
        'full_name' => 'Costing Test Admin', 'email' => 'costing@example.test',
        'password_hash' => bcrypt('test-password'), 'role' => 'admin',
    ]);
    $this->actingAs($this->costAdmin, 'admin');
});

function costingFixture(?string $cost = '180.0000', string $status = 'Preparing', string $payment = 'Paid'): array
{
    $category = Category::firstOrCreate(['name' => 'Test meals']);
    $product = Product::create(['category_id' => $category->category_id, 'name' => 'Test meal', 'base_price' => 85, 'is_available' => true]);
    $product->forceFill(['inventory_recipe_configured' => true])->save();
    $ingredient = Ingredient::create(['ingredient_name' => 'Test chicken ' . $product->product_id, 'current_stock' => 10, 'unit_of_measure' => 'kg', 'reorder_level' => 1, 'unit_cost' => $cost]);
    IngredientRecipe::create(['product_id' => $product->product_id, 'ingredient_id' => $ingredient->ingredient_id, 'quantity_required' => '0.200']);
    $order = Order::create(['order_type' => 'Walk-in', 'order_date' => now(), 'total_amount' => 170, 'order_status' => $status]);
    $order->items()->create(['product_id' => $product->product_id, 'quantity' => 2, 'unit_price' => 85, 'subtotal' => 170]);
    Payment::create(['order_id' => $order->order_id, 'payment_method' => 'Cash', 'payment_status' => $payment, 'payment_date' => $payment === 'Paid' ? now() : null]);
    return [$ingredient, $order];
}

test('supplier stock in records purchase total and changes future reference cost', function () {
    [$ingredient] = costingFixture();
    $this->patch(route('admin.inventory.adjust', $ingredient->ingredient_id), ['direction' => 'add', 'quantity' => '2.50', 'reason' => 'Supplier purchase', 'purchase_cost' => '500.00'])->assertRedirect(route('admin.inventory.index'));
    expect((float) $ingredient->fresh()->current_stock)->toBe(12.5);
    expect((float) $ingredient->fresh()->unit_cost)->toBe(200.0);
    $log = InventoryLog::where('ingredient_id', $ingredient->ingredient_id)->firstOrFail();
    expect((float) $log->total_cost)->toBe(500.0);
    expect((float) $log->unit_cost_at_movement)->toBe(200.0);
});

test('supplier purchase requires cost and leaves stock unchanged on validation failure', function () {
    [$ingredient] = costingFixture();
    $this->patch(route('admin.inventory.adjust', $ingredient->ingredient_id), ['direction' => 'add', 'quantity' => '2.50', 'reason' => 'Supplier purchase'])->assertSessionHasErrors('purchase_cost');
    expect((float) $ingredient->fresh()->current_stock)->toBe(10.0);
});

test('fulfilled order stores historical cost once and does not reprice after ingredient edit', function () {
    [$ingredient, $order] = costingFixture();
    $this->post(route('admin.pos.complete', $order->order_id))->assertRedirect(route('admin.pos.show', $order->order_id));
    expect((float) $ingredient->fresh()->current_stock)->toBe(9.6);
    $receipt = DB::table('order_stock_deductions')->where('order_id', $order->order_id)->first();
    expect((float) $receipt->total_ingredient_cost)->toBe(72.0);
    $ingredient->update(['unit_cost' => 250]);
    $this->post(route('admin.pos.complete', $order->order_id))->assertSessionHasErrors('sale');
    expect((float) $ingredient->fresh()->current_stock)->toBe(9.6);
    expect((float) InventoryLog::where('ingredient_id', $ingredient->ingredient_id)->firstOrFail()->total_cost)->toBe(72.0);
    $summary = app(IngredientSalesSummary::class)->summarize(now()->startOfDay(), now()->endOfDay());
    expect($summary['costedRevenue'])->toBe(170.0)->and($summary['ingredientCost'])->toBe(72.0)->and($summary['estimatedGrossProfit'])->toBe(98.0);
});

test('missing historical costs remain unavailable and preparing or cancelled orders do not enter margin', function () {
    [$ingredient, $unknown] = costingFixture(null);
    $this->post(route('admin.pos.complete', $unknown->order_id))->assertRedirect();
    expect(DB::table('order_stock_deductions')->where('order_id', $unknown->order_id)->value('total_ingredient_cost'))->toBeNull();
    costingFixture('180', 'Delivered'); // historical order without a receipt
    costingFixture('180', 'Preparing');
    costingFixture('180', 'Cancelled');
    costingFixture('180', 'Delivered', 'Pending');
    $summary = app(IngredientSalesSummary::class)->summarize(now()->startOfDay(), now()->endOfDay());
    expect($summary['costedOrders'])->toBe(0)->and($summary['missingCostOrders'])->toBe(2)->and($summary['estimatedGrossProfit'])->toBeNull();
    $this->get(route('admin.reports.index'))->assertOk()->assertSee('0 costed / 2 paid, delivered orders')->assertDontSee('Record spending');
});

test('insufficient inventory rolls back cost and quantity changes', function () {
    [$ingredient, $order] = costingFixture();
    $ingredient->update(['current_stock' => '0.10']);
    $this->post(route('admin.pos.complete', $order->order_id))->assertSessionHasErrors('order_status');
    expect((float) $ingredient->fresh()->current_stock)->toBe(0.1);
    expect($order->fresh()->order_status)->toBe('Preparing');
    expect(DB::table('order_stock_deductions')->where('order_id', $order->order_id)->exists())->toBeFalse();
    expect(InventoryLog::where('ingredient_id', $ingredient->ingredient_id)->exists())->toBeFalse();
});
