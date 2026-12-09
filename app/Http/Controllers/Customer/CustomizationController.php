<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\MenuSections;
use Illuminate\Http\Request;

class CustomizationController extends Controller
{
    public function show(int $product)
    {
        return $this->render($product);
    }

    public function edit(Request $request, string $line)
    {
        $cart = $request->session()->get('crispycloud_cart', []);
        abort_unless(isset($cart[$line]) && empty($cart[$line]['meal_line_id']), 404);
        $entry = $cart[$line];
        $drink = collect($cart)->first(fn ($item) => ($item['meal_line_id'] ?? null) === $line);
        return $this->render((int) $entry['product_id'], $line, $entry, $drink);
    }

    private function render(int $product, ?string $editingLine = null, array $entry = [], ?array $drink = null)
    {
        $item = Product::with([
            'category',
            'addOns' => fn ($query) => $query->where('is_available', true),
            'components' => fn ($query) => $query->where('is_removable', true),
        ])->where('is_available', true)->findOrFail($product);

        $isBeverage = MenuSections::isBeverageCategory($item->category?->name);
        if ($isBeverage) {
            // A drink is always its own product, never customized with meal extras.
            $item->setRelation('addOns', $item->addOns->take(0));
            $item->setRelation('components', $item->components->take(0));
        } else {
            $item->setRelation('addOns', $item->addOns->reject(
                fn ($addon) => MenuSections::isDrinkAddOnName($addon->name)
            )->values());
        }

        $beverages = $isBeverage ? collect() : Product::query()
            ->with('category')->where('is_available', true)->orderBy('name')->get()
            ->filter(fn ($option) => MenuSections::isBeverageCategory($option->category?->name))
            ->values();

        return view('customer.customize.show', [
            'product' => $item,
            'beverages' => $beverages,
            'isBeverage' => $isBeverage,
            'editingLine' => $editingLine,
            'entry' => $entry,
            'editingDrink' => $drink,
        ]);
    }
}
