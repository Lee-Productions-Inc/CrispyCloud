@extends('layouts.admin')
@section('title', $ingredient->exists ? 'Edit Ingredient' : 'Add Ingredient')
@section('content')
<div class="a-page-head ai-heading">
    <div><h1>{{ $ingredient->exists ? 'Edit ingredient' : 'Add ingredient' }}</h1></div>
    <a class="ai-button ai-button-subtle" href="{{ route('admin.inventory.index') }}">← Back to inventory</a>
</div>
@include('admin.inventory.partials.nav')
<section class="a-panel ai-form-panel">
    @if($errors->any())<div class="ai-error" role="alert"><strong>Please check these fields:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $ingredient->exists ? route('admin.inventory.update', $ingredient->ingredient_id) : route('admin.inventory.store') }}" class="ai-ingredient-form ai-cost-ingredient-form">
        @csrf
        @if($ingredient->exists)@method('PUT')@endif
        <label class="ai-field ai-wide" for="ing-name"><span>Ingredient name *</span><input id="ing-name" name="ingredient_name" maxlength="120" value="{{ old('ingredient_name', $ingredient->ingredient_name) }}" placeholder="e.g. Chicken Breast or Coke 330 mL bottle" required></label>
        <label class="ai-field" for="ing-unit"><span>Unit of measure *</span><select id="ing-unit" name="unit_of_measure" required>
            <option value="">Choose a unit</option>
            @foreach($units as $unit)<option value="{{ $unit }}" @selected(old('unit_of_measure', $ingredient->unit_of_measure) === $unit)>{{ $unit }}</option>@endforeach
        </select></label>
        <label class="ai-field" for="ing-threshold"><span>Reorder threshold *</span><input id="ing-threshold" name="reorder_level" type="number" step="0.01" min="0" max="99999999.99" value="{{ old('reorder_level', \App\Support\IngredientCost::formatQuantityInput($ingredient->reorder_level ?? 0)) }}" required><small>Low-stock alert at or below this quantity. Up to 2 decimal places.</small></label>
        <label class="ai-field ai-wide ai-cost-field" for="ing-unit-cost"><span>Unit cost (₱)</span><input id="ing-unit-cost" name="unit_cost" type="number" min="0" max="999999.9999" step="0.0001" inputmode="decimal" value="{{ old('unit_cost', \App\Support\IngredientCost::formatUnitCost($ingredient->unit_cost, false)) }}" placeholder="Not configured"><small>Per stock unit. Blank = unknown; 0 = no cost. Up to 4 decimal places.</small></label>
        @unless($ingredient->exists)
            <label class="ai-field ai-wide" for="ing-opening"><span>Opening stock *</span><input id="ing-opening" type="number" name="opening_stock" step="0.01" min="0" max="99999999.99" value="{{ old('opening_stock', '0') }}" required><small>Positive opening stock is logged in Stock History.</small></label>
        @else
            <div class="ai-edit-stock ai-wide"><strong>Current balance: {{ number_format((float)$ingredient->current_stock, 2) }} {{ $ingredient->unit_of_measure }}</strong><p>Update stock via <a href="{{ route('admin.inventory.index') }}">Adjust stock</a>.</p></div>
        @endunless
        <div class="ai-form-actions ai-wide"><button type="submit" class="ai-button ai-button-primary">{{ $ingredient->exists ? 'Save changes' : 'Add ingredient' }}</button><a href="{{ route('admin.inventory.index') }}" class="ai-button ai-button-subtle">Cancel</a></div>
    </form>
</section>
@endsection
