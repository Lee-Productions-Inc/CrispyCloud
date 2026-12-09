<?php

use App\Models\User;
use App\Support\CustomerItemCount;

function crispyCountLine(string $name, int $price, int $qty = 1, ?string $parent = null): array
{
    return ['name' => $name, 'quantity' => $qty, 'unit_price_cents' => $price,
        'meal_line_id' => $parent, 'add_ons' => [], 'removals' => [], 'item_notes' => '', 'sauce_choice' => null];
}

test('cart badges and selection count meals once while still charging both drinks', function () {
    $cart = [
        'meal1' => crispyCountLine('Fried Pork Liempo', 11000),
        'coke' => crispyCountLine('Coke', 1500, 1, 'meal1'),
        'meal2' => crispyCountLine('Hungarian Sausage', 12000),
        'sprite' => crispyCountLine('Sprite', 1500, 1, 'meal2'),
    ];
    $this->withSession(['crispycloud_cart' => $cart])->get(route('customer.cart.index'))
        ->assertOk()->assertSee('ccn-cart-count" aria-label="2 items">2<', false)
        ->assertSee('ccn-mobile-count">2<', false)->assertSee('ccc-count-pill">2 items<', false)
        ->assertSee('data-selected-quantity>2<', false)->assertSee('data-selected-subtotal>₱260.00<', false)
        ->assertSee('data-qty="1" data-cents="12500"', false)->assertSee('data-qty="1" data-cents="13500"', false);
    $this->withSession(['crispycloud_checkout_lines' => ['meal1']])->get(route('customer.cart.index'))
        ->assertOk()->assertSee('data-selected-quantity>1<', false)->assertSee('data-selected-subtotal>₱125.00<', false);
    $this->actingAs(User::create(['full_name' => 'Count Test', 'email' => 'count@example.test', 'password_hash' => bcrypt('test')]), 'web');
    $this->get(route('customer.checkout.index'))->assertOk()->assertSee('1 item in this order')
        ->assertSee('Coke')->assertDontSee('Sprite')->assertSee('₱125.00');
    $this->patch(route('customer.cart.update', 'meal1'), ['quantity' => 2])->assertRedirect();
    $this->get(route('customer.cart.index'))->assertOk()->assertSee('ccc-count-pill">3 items<', false)
        ->assertSee('data-qty="2" data-cents="25000"', false)->assertSee('data-selected-quantity>2<', false);
});

test('individual drinks, plain meals and older unlinked lines keep their quantities', function () {
    $plain = crispyCountLine('Rice meal', 8500);
    $drink = crispyCountLine('Coke', 1500, 2);
    $orphan = crispyCountLine('Sprite', 1500, 1, 'absent');
    expect(CustomerItemCount::cart([]))->toBe(0)
        ->and(CustomerItemCount::cart([$plain]))->toBe(1)
        ->and(CustomerItemCount::cart([$plain, $drink]))->toBe(3)
        ->and(CustomerItemCount::cart([$orphan]))->toBe(1);
    $this->withSession(['crispycloud_cart' => ['plain' => $plain]])->get(route('customer.cart.index'))
        ->assertOk()->assertSee('ccc-count-pill">1 item<', false)->assertSee('aria-label="1 item">1<', false);
});

test('saved order labels respect meal groups without guessing historical pairings', function () {
    $pair = (object) ['quantity' => 1, 'meal_group_key' => 'group-a'];
    $single = (object) ['quantity' => 1];
    expect(CustomerItemCount::orderLabel([$pair, $pair]))->toBe('1 item')
        ->and(CustomerItemCount::orderLabel([$pair, $pair, $single]))->toBe('2 items')
        ->and(CustomerItemCount::orderLabel([$single, $single]))->toBe('2 items')
        ->and(CustomerItemCount::orderLabel([$pair, (object) ['quantity' => 2, 'meal_group_key' => 'group-a']]))->toBe('3 items');
});
