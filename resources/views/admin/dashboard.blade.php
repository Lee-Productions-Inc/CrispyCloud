@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
    <div class="cc-dashboard-page">
    <div class="a-page-head">
        <div>
            <h1>Dashboard</h1>
        </div>
    </div>

    <section class="ar-filter-card a-panel" aria-label="Dashboard financial period">
        <div class="ar-filter-main">
            <div class="ar-segments" role="group" aria-label="Financial period">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('admin.dashboard', ['period' => $key]) }}" class="ar-segment {{ $period === (string) $key ? 'is-active' : '' }}" @if ($period === (string) $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
            <div class="ar-date-display"><span>Selected dates</span><strong>{{ $dateLabel }}</strong></div>
        </div>
    </section>

    <section class="a-stats a-stats-finance" aria-label="{{ $periodLabel }} financial overview">
        <article class="a-stat">
            <div class="a-stat-top"><span>Paid revenue</span></div>
            <strong>₱{{ number_format($paidSales, 2) }}</strong>
            <small>Includes delivery fees</small>
        </article>
        <article class="a-stat">
            <div class="a-stat-top"><span>Costed product sales</span></div>
            <strong>₱{{ number_format($costing['costedRevenue'], 2) }}</strong>
            <small>Excludes delivery fees</small>
        </article>
        <article class="a-stat">
            <div class="a-stat-top"><span>Ingredient cost</span></div>
            <strong>{{ $costing['ingredientCost'] === null ? '—' : '₱' . number_format($costing['ingredientCost'], 2) }}</strong>
            <small>Saved at fulfillment</small>
        </article>
        <article class="a-stat cc- -stat">
            <div class="a-stat-top"><span>Estimated gross profit</span></div>
            <strong @class(['cc-negative-profit' => $costing['estimatedGrossProfit'] !== null && $costing['estimatedGrossProfit'] < 0])>{{ $costing['estimatedGrossProfit'] === null ? '—' : ($costing['estimatedGrossProfit'] < 0 ? '−₱' : '₱') . number_format(abs($costing['estimatedGrossProfit']), 2) }}</strong>
            <small>Costed sales − ingredient cost</small>
        </article>
    </section>
    <div class="a-dashboard-meta" aria-label="Current and all-time business activity">
        <span><strong>{{ number_format($totalOrders) }}</strong> total orders (all-time)</span>
        <span><strong>{{ number_format($activeOrders) }}</strong> online preparing</span>
        <span><strong>{{ number_format($totalCustomers) }}</strong> customers (all-time)</span>
    </div>

    <section class="cc-dashboard-columns" aria-label="Performance and operations">
        <div class="cc-dashboard-column cc-dashboard-primary">
        <article class="a-panel a-chart-panel cc-sales-trend">
            <div class="a-panel-header cc-performance-header">
                <div><h2>Sales</h2><p>{{ $periodLabel }} · paid online &amp; walk-in</p></div>
                <div class="cc-trend-total"><strong>₱{{ number_format($periodSales, 2) }}</strong><small>Period total</small></div>
            </div>
            <div class="a-chart-wrap cc-trend-plot">
                <svg viewBox="0 35 620 194" class="a-chart" role="img" aria-label="Selected-period paid sales by payment date, including delivery fees">
                    @foreach ([1, .75, .5, .25, 0] as $fraction)
                        @php
                            $tick = $maxValue * $fraction;
                            $tickY = 194 - 145 * $fraction;
                        @endphp
                        <line x1="{{ $chartLeft }}" y1="{{ $tickY }}" x2="{{ $chartRight }}" y2="{{ $tickY }}" class="a-gridline" />
                        <text x="{{ $chartLeft - 10 }}" y="{{ $tickY + 4 }}" text-anchor="end" class="a-chart-label cc-trend-tick">₱{{ number_format($tick, $tick == floor($tick) ? 0 : 2) }}</text>
                    @endforeach
                    <polygon points="{{ $chartPoints[0]['x'] }},194 {{ $chartPolyline }} {{ $chartPoints[count($chartPoints) - 1]['x'] }},194" class="cc-trend-area" />
                    <polyline points="{{ $chartPolyline }}" class="a-graph-line" />
                    @foreach ($chartPoints as $p)
                        <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="{{ count($dailyValues) > 14 ? 2.7 : 4.8 }}" class="a-graph-point">
                            <title>{{ $dailyValues[$loop->index]['date'] }}: ₱{{ number_format($p['value'], 2) }}</title>
                        </circle>
                    @endforeach
                    @foreach ($dailyValues as $i => $d)
                        @if ($i === 0 || $loop->last || ($i % $labelEvery === 0 && count($dailyValues) - 1 - $i >= $labelEvery / 2))
                            <text x="{{ $chartPoints[$i]['x'] }}" y="219" text-anchor="middle" class="a-chart-label cc-trend-day">{{ $d['label'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>
            <p class="a-chart-caption">By payment date · includes delivery fees</p>
            <details class="a-chart-details cc-trend-details"><summary>Daily sales</summary>
                <div class="a-daily-table">
                    @foreach ($dailyValues as $d)
                        <span>{{ $d['date'] }}</span><strong>₱{{ number_format($d['value'], 2) }}</strong>
                    @endforeach
                </div>
            </details>
        </article>
        <article class="a-panel a-recent-panel">
            <div class="a-panel-header"><div><h2>Online order queue</h2></div></div>
            @if($recentOrders->isEmpty())
                <div class="a-empty"><strong>No orders yet</strong></div>
            @else
                <div class="a-table-wrap"><table class="a-table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach($recentOrders as $order)
                    @php $s = strtolower(str_replace(' ', '-', $order->order_status)); @endphp
                    <tr @class(['cc-queue-active' => $order->order_status === 'Preparing'])>
                        <td><strong>#CP-{{ $order->order_id }}</strong><small>{{ $order->order_date?->format('M d · h:i A') }}</small></td>
                        <td>{{ $order->customer?->full_name ?? 'Customer unavailable' }}</td>
                        <td>{{ $order->items->sum('quantity') }}</td>
                        <td>₱{{ number_format((float)$order->total_amount, 2) }}</td>
                        <td><span class="a-status status-{{ $s }}">{{ $order->order_status }}</span>@if($order->hasPendingCancellation())<small class="font-semibold text-amber-800">Cancellation requested</small>@endif</td>
                        <td><a class="a-view" href="{{ route('admin.orders.show', $order->order_id) }}">View</a></td>
                    </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </article>
        </div>
        <div class="cc-dashboard-column cc-dashboard-secondary">
        <article class="a-panel cc-dashboard-ranking">
            <div class="a-panel-header cc-performance-header"><div><h2>Top-selling products</h2><p>{{ $periodLabel }} · paid online &amp; walk-in</p></div></div>
            @forelse ($topProducts as $product)
                <div class="a-product-row cc-ranked-product">
                    <span class="a-product-rank">{{ $loop->iteration }}</span>
                    <div><strong>{{ $product->name }}</strong></div>
                    <small class="cc-ranked-units"><b>{{ number_format($product->units_sold) }}</b> units sold</small>
                </div>
            @empty
                <div class="a-empty"><strong>No paid sales in this period</strong></div>
            @endforelse
        </article>
        <article class="a-panel a-alert-panel">
            <div class="a-panel-header"><div><h2>Low stock alerts</h2><p>At or below reorder level</p></div></div>
            @forelse($lowStock as $ingredient)
                <div class="a-stock-row"><span>{{ $ingredient->ingredient_name }}</span><strong>{{ number_format((float)$ingredient->current_stock, 2) }} {{ $ingredient->unit_of_measure }}</strong></div>
            @empty
                <div class="a-empty"><strong>No low-stock items</strong></div>
            @endforelse
        </article>
        </div>
    </section>
    </div>
@endsection
