<?php

use App\Models\AddOn;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    $food = Category::create(['name' => 'Meals']);
    $beverages = Category::create(['name' => 'Drinks']);
    $this->meal = Product::create(['category_id' => $food->category_id, 'name' => 'Cheese Chick Pops', 'base_price' => 85, 'is_available' => true]);
    $this->drink = Product::create(['category_id' => $beverages->category_id, 'name' => 'Coke', 'base_price' => 15, 'is_available' => true]);
    $this->extra = AddOn::create(['name' => 'Extra Rice', 'price' => 15, 'is_available' => true]);
    $this->meal->addOns()->attach($this->extra->addon_id);
    $this->customer = User::create(['full_name' => 'Cart Test Customer', 'email' => 'editable-cart@example.test', 'password_hash' => bcrypt('test-password')]);
    $this->actingAs($this->customer, 'web');
});

function editableMealPayload($test, int $quantity = 1): array
{
    return ['quantity' => $quantity, 'beverage_id' => $test->drink->product_id,
        'add_ons' => [$test->extra->addon_id => 1], 'item_notes' => 'Extra crispy'];
}

test('editing replaces a meal group and retains explicit selection', function () {
    $this->post(route('customer.cart.store', $this->meal->product_id), editableMealPayload($this))->assertRedirect(route('customer.cart.index'));
    $cart = session('crispycloud_cart');
    $root = array_key_first($cart);
    $this->withSession(['crispycloud_checkout_lines' => array_keys($cart)]);
    $this->get(route('customer.cart.edit', $root))->assertOk()->assertSee('Save changes')->assertSee('Extra crispy');
    $this->patch(route('customer.cart.replace', $root), editableMealPayload($this, 2))->assertRedirect(route('customer.cart.index'));
    $edited = session('crispycloud_cart');
    expect(count($edited))->toBe(2)->and($edited[$root]['quantity'])->toBe(2);
    $child = collect($edited)->first(fn ($line) => ($line['meal_line_id'] ?? null) === $root);
    expect($child['quantity'])->toBe(2)->and(count(session('crispycloud_checkout_lines')))->toBe(2);
    $this->patch(route('customer.cart.replace', $root), ['quantity' => 1])->assertRedirect(route('customer.cart.index'));
    expect(count(session('crispycloud_cart')))->toBe(1)->and(session('crispycloud_cart')[$root]['add_ons'])->toBe([]);
});

test('invalid edit does not remove an attached drink or change the original meal', function () {
    $this->post(route('customer.cart.store', $this->meal->product_id), editableMealPayload($this))->assertRedirect();
    $before = session('crispycloud_cart');
    $this->patch(route('customer.cart.replace', array_key_first($before)), ['quantity' => 0])->assertSessionHasErrors('quantity');
    expect(session('crispycloud_cart'))->toBe($before);
    $this->get(route('customer.cart.edit', 'missing'))->assertNotFound();
});

test('checkout persists explicit meal grouping and reorder restores it without merging standalone drinks', function () {
    $this->post(route('customer.cart.store', $this->meal->product_id), editableMealPayload($this))->assertRedirect();
    $this->post(route('customer.cart.store', $this->drink->product_id), ['quantity' => 1])->assertRedirect();
    $this->post(route('customer.checkout.store'), ['recipient_name' => 'Test Customer', 'recipient_phone' => '09123456789',
        'address_line' => 'Test address', 'city' => 'Test city', 'postal_code' => '2400', 'payment_method' => 'COD'])->assertRedirect();
    $order = Order::where('customer_id', $this->customer->user_id)->firstOrFail();
    $items = $order->items()->get();
    expect($items->count())->toBe(3)->and($items->whereNotNull('meal_group_key')->count())->toBe(2);
    expect($items->whereNotNull('meal_group_key')->pluck('meal_group_key')->unique()->count())->toBe(1);
    $order->update(['order_status' => 'Delivered']);
    $this->post(route('customer.orders.reorder', $order->order_id))->assertRedirect(route('customer.cart.index'));
    $cart = session('crispycloud_cart');
    expect(count($cart))->toBe(3)->and(collect($cart)->filter(fn ($item) => !empty($item['meal_line_id']))->count())->toBe(1);
    $meal = collect($cart)->firstWhere('product_id', $this->meal->product_id);
    expect($meal['add_ons'][0]['quantity'])->toBe(1)->and($meal['item_notes'])->toBe('Extra crispy');
});

test('old orders with no recorded group are not guessed', function () {
    $order = Order::create(['customer_id' => $this->customer->user_id, 'order_date' => now(), 'order_status' => 'Delivered', 'order_type' => 'Delivery', 'total_amount' => 130]);
    foreach ([$this->meal, $this->drink] as $product) {
        $order->items()->create(['product_id' => $product->product_id, 'quantity' => 1, 'unit_price' => $product->base_price, 'subtotal' => $product->base_price]);
    }
    $this->post(route('customer.orders.reorder', $order->order_id))->assertRedirect(route('customer.cart.index'));
    expect(collect(session('crispycloud_cart'))->filter(fn ($item) => !empty($item['meal_line_id']))->count())->toBe(0);
});
