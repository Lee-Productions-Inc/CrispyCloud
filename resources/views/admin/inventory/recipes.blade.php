@extends('layouts.admin')
@section('title', 'Inventory · Recipe Setup')
@section('content')
<div class="a-page-head ai-heading">
    <div><h1>Recipe Setup</h1></div>
    <a href="{{ route('admin.inventory.index') }}" class="ai-button ai-button-subtle">Back to Stock</a>
</div>
@include('admin.inventory.partials.nav')


<section class="a-panel ai-panel air-recipe-panel" aria-label="Configure inventory recipe">
    <div class="air-step-head"><span class="air-step-number">1</span><div><h2>Choose a product</h2></div></div>
    <nav class="air-choice-tabs air-sub-tabs" aria-label="Product type">
        @foreach(['all' => 'All Products', 'food' => 'Food', 'beverages' => 'Beverages'] as $code => $label)
            <a class="{{ $section === $code ? 'active' : '' }}" href="{{ route('admin.inventory.recipes.index', ['section' => $code]) }}" @if($section === $code) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="air-setup-progress"><strong>{{ $configuredCount }} of {{ $choiceCount }} configured</strong></div>
    @if($errors->any())<div class="ai-error" role="alert"><strong>Recipe not saved</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif

    @if($choices->isEmpty())
        <div class="a-empty"><strong>No products to configure</strong><p>Add a product first.</p></div>
    @else
        <form class="ai-filter air-target-filter" action="{{ route('admin.inventory.recipes.index') }}" method="GET">
            <input type="hidden" name="section" value="{{ $section }}">
            <label class="ai-field" for="air-target"><span>Product</span>
                <select id="air-target" name="id" required>
                    @foreach($choices as $choice)
                        <option value="{{ $choice->getKey() }}" @selected($target?->getKey() === $choice->getKey())>{{ $choice->name }} · {{ $choice->inventory_recipe_configured ? 'Configured' : 'Needs setup' }}</option>
                    @endforeach
                </select>
            </label>
            <button class="ai-button ai-button-primary" type="submit">Open recipe</button>
        </form>

        @if($target)
            @php
                $formRoute = route('admin.inventory.recipes.update', $target->getKey());
                $emptyConfigured = (bool) $target->inventory_recipe_configured && empty($recipes);
                $title = $target->name;
                $beverage = \App\Support\MenuSections::isBeverageCategory($target->category?->name);
            @endphp
            <div class="air-recipe-divider"></div>
            <div class="air-step-head"><span class="air-step-number">2</span><div><h2>{{ $title }}</h2>
                <p>@if($target->inventory_recipe_configured)<span class="air-readiness ready">✓ Recipe configured</span>@else<span class="air-readiness unready">Needs recipe setup</span>@endif
                    · Quantities apply to <strong>one</strong> product.</p>
            </div></div>

            <form method="POST" action="{{ $formRoute }}" id="air-recipe-form">
                @csrf @method('PUT')
                @if($ingredients->isEmpty())
                    <div class="a-empty"><strong>No ingredients yet</strong><p><a href="{{ route('admin.inventory.create') }}">Add ingredients first</a>, unless this item intentionally consumes no tracked stock.</p></div>
                @else
                    <div class="air-step-head air-step-spaced"><span class="air-step-number">3</span><div><h3>Ingredient usage</h3><p>Per base product; 0 for unused ingredients.</p></div></div>
                    <label class="ai-field air-ingredient-search" for="air-ingredient-search"><span>Search ingredients</span><input id="air-ingredient-search" type="search" placeholder="Search chicken, rice, Coke bottle…" autocomplete="off"></label>
                    <div class="air-cost-summary"><span>Cost per base product</span><p id="air-recipe-cost" aria-live="polite">Estimated recipe cost: —</p><small>Current unit costs.</small></div>
                    <div class="a-table-wrap"><table class="a-table ai-table ai-recipe-table" id="air-recipe-table">
                        <thead><tr><th scope="col">Ingredient</th><th scope="col">Stock on hand</th><th scope="col">Used per item</th></tr></thead>
                        <tbody>@foreach($ingredients as $ingredient)
                            <tr><td><strong>{{ $ingredient->ingredient_name }}</strong><small>Unit: {{ $ingredient->unit_of_measure }} · {{ $ingredient->unit_cost === null ? 'Cost not set' : '₱' . \App\Support\IngredientCost::formatUnitCost($ingredient->unit_cost) . '/unit' }}</small></td>
                                <td>{{ number_format((float)$ingredient->current_stock, 2) }} {{ $ingredient->unit_of_measure }}</td>
                                <td><label class="ai-recipe-field"><span class="ai-sr-only">{{ $ingredient->ingredient_name }} used per item</span>
                                    <input data-stock-amount data-unit-cost="{{ $ingredient->unit_cost ?? '' }}" type="number" name="quantities[{{ $ingredient->ingredient_id }}]" min="0" max="9999999.99" step="0.01" inputmode="decimal" value="{{ old('quantities.'.$ingredient->ingredient_id, \App\Support\IngredientCost::formatQuantityInput($recipes[$ingredient->ingredient_id] ?? 0)) }}" required>
                                    <span>{{ $ingredient->unit_of_measure }}</span>
                                </label></td>
                            </tr>
                        @endforeach</tbody>
                    </table></div>
                @endif
                <div class="air-no-effect">
                    <label for="air-no-effect-checkbox"><input id="air-no-effect-checkbox" type="checkbox" name="no_stock_effect" value="1" @checked(old('no_stock_effect') || ($emptyConfigured && !old('quantities')))>
                        <span><strong>No stock effect</strong><small>Clears all ingredient quantities.</small></span>
                    </label>
                </div>
                <label class="air-confirm"><input type="checkbox" name="confirmed_recipe" value="1" required><span>I confirm the quantities and units.</span></label>
                <div class="ai-form-actions"><button class="ai-button ai-button-primary" type="submit">Save recipe</button><a class="ai-button ai-button-subtle" href="{{ route('admin.inventory.index') }}">Cancel</a></div>
            </form>
        @endif
    @endif
</section>
<div class="air-hint">Applies to future fulfillments only. Extras and removals are not deducted separately. Past deductions remain unchanged.</div>
<script src="{{ asset('js/admin-recipe-editor.js') }}" defer></script>
@endsection
