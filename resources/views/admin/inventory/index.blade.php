@extends('layouts.admin')
@section('title', 'Inventory · Ingredients & Stock')
@section('content')
<div class="a-page-head ai-heading">
    <div>
        <h1>Ingredients & Stock</h1>

    </div>
    <a class="ai-button ai-button-primary" href="{{ route('admin.inventory.create') }}">+ Add ingredient</a>
</div>
@include('admin.inventory.partials.nav')



<div class="ai-overview ai-cost-overview" aria-label="Current inventory summary">
    <div class="ai-stat"><span>Ingredients tracked</span><strong>{{ $totalIngredients }}</strong></div>
    <div class="ai-stat ai-stat-warning"><span>Low stock</span><strong>{{ $lowIngredients }}</strong><small>At or below the reorder level</small></div>
    <div class="ai-stat ai-stat-danger"><span>Out of stock</span><strong>{{ $outIngredients }}</strong></div>
    <div class="ai-stat ai-stock-value"><span>Estimated inventory value</span><strong>₱{{ number_format($inventoryValue, 2) }}</strong><small>{{ $uncostedIngredients }} stocked ingredients without cost · partial value</small></div>
</div>

<section class="a-panel ai-panel" aria-label="Ingredients">
    <div class="ai-section-head">
        <div><h2>Stock balances</h2></div>

    </div>
    <form method="GET" action="{{ route('admin.inventory.index') }}" class="ai-filter" role="search">
        <label class="ai-field" for="ai-search"><span>Search ingredient</span><input id="ai-search" name="q" type="search" maxlength="80" value="{{ $search }}" placeholder="Rice, chicken, Coke bottle…"></label>
        <label class="ai-field" for="ai-status"><span>Stock status</span><select id="ai-status" name="status">
            @foreach(['all' => 'All stock', 'in' => 'In stock', 'low' => 'Low stock', 'out' => 'Out of stock'] as $code => $label)
                <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
            @endforeach
        </select></label>
        <button class="ai-button ai-button-primary" type="submit">Filter</button>
        <a class="ai-button ai-button-subtle" href="{{ route('admin.inventory.index') }}">Clear</a>
    </form>
    @if($errors->any())
        <div class="ai-error" role="alert"><strong>Stock was not updated</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if($ingredients->isEmpty())
        <div class="a-empty"><strong>No matching ingredients</strong><p>Try another filter.</p></div>
    @else
        <div class="a-table-wrap"><table class="a-table ai-table">
            <thead><tr><th scope="col">Ingredient</th><th scope="col">Available</th><th scope="col">Unit cost</th><th scope="col">Stock value</th><th scope="col">Reorder level</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>@foreach($ingredients as $item)
                @php
                    $stock = (float) $item->current_stock;
                    $level = (float) $item->reorder_level;
                    $stockStatus = $stock <= 0 ? 'out' : ($stock <= $level ? 'low' : 'in');
                @endphp
                <tr>
                    <td><strong>{{ $item->ingredient_name }}</strong></td>
                    <td><strong>{{ number_format($stock, 2) }} {{ $item->unit_of_measure }}</strong></td>
                    <td>{{ $item->unit_cost === null ? 'Not set' : '₱' . \App\Support\IngredientCost::formatUnitCost($item->unit_cost) }}@if($item->unit_cost !== null)<small>per {{ $item->unit_of_measure }}</small>@endif</td>
                    <td>{{ $item->unit_cost === null ? '—' : '₱' . number_format($stock * (float)$item->unit_cost, 2) }}</td>
                    <td>{{ number_format($level, 2) }} {{ $item->unit_of_measure }}</td>
                    <td><span class="ai-chip ai-chip-{{ $stockStatus }}">{{ ['out' => 'Out of stock', 'low' => 'Low stock', 'in' => 'In stock'][$stockStatus] }}</span></td>
                    <td><div class="ai-cell-actions"><a href="{{ route('admin.inventory.edit', $item->ingredient_id) }}" class="ai-small-link">Edit details</a><a href="{{ route('admin.inventory.logs', ['ingredient' => $item->ingredient_id]) }}" class="ai-small-link">History</a></div></td>
                </tr>
                <tr class="ai-adjust-row"><td colspan="7">
                    <details class="ai-adjust-details" @if($errors->any()) open @endif>
                        <summary>Adjust stock · {{ $item->ingredient_name }} <span aria-hidden="true">⌄</span></summary>
                        <form class="ai-adjust-form ai-cost-adjust" method="POST" action="{{ route('admin.inventory.adjust', $item->ingredient_id) }}">
                            @csrf @method('PATCH')
                            <label class="ai-field"><span>Adjustment</span><select name="direction" required><option value="add">Stock In (+)</option><option value="remove">Stock Out (−)</option></select></label>
                            <label class="ai-field"><span>Quantity ({{ $item->unit_of_measure }})</span><input name="quantity" type="number" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" placeholder="0.00" required></label>
                            <label class="ai-field ai-reason"><span>Reason</span>
                                <select name="reason" required data-stock-reason><option value="">Select reason</option></select>
                            </label>
                            <label class="ai-field ai-reason ai-purchase-field" data-stock-other-wrap hidden><span>Specify reason</span><input name="reason_other" type="text" minlength="3" maxlength="450" placeholder="Enter reason" disabled></label>
                            <label class="ai-field ai-reason ai-purchase-field" data-purchase-cost-wrap hidden><span>Total purchase cost (₱)</span><input name="purchase_cost" type="number" min="0" max="99999999999.99" step="0.01" placeholder="0.00" disabled><small>Purchase total ÷ quantity = new unit cost.</small></label>
                            <div class="ai-adjust-actions"><button class="ai-button ai-button-primary" type="submit">Save stock change</button></div>
                        </form>
                    </details>
                </td></tr>
            @endforeach</tbody>
        </table></div>
        @if($ingredients->hasPages())<div class="a-pagination">
            @if($ingredients->onFirstPage())<span aria-disabled="true">← Previous</span>@else<a href="{{ $ingredients->previousPageUrl() }}">← Previous</a>@endif
            <span>Page {{ $ingredients->currentPage() }} of {{ $ingredients->lastPage() }}</span>
            @if($ingredients->hasMorePages())<a href="{{ $ingredients->nextPageUrl() }}">Next →</a>@else<span aria-disabled="true">Next →</span>@endif
        </div>@endif
    @endif
</section>
<script src="{{ asset('js/admin-stock-reasons.js') }}" defer></script>
@endsection
