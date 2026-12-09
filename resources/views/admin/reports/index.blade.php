@extends('layouts.admin')
@section('title', 'Sales Reports')
@section('content')
    <div class="a-page-head ar-page-head">
        <div>
            <h1>Sales &amp; Reports</h1>
        </div>
        <div class="ar-head-actions">
            <a href="{{ route('admin.reports.export', $exportParams) }}" class="ar-button ar-button-primary">Export CSV</a>
        </div>
    </div>

    <section class="ar-filter-card a-panel" aria-label="Report date filters">
        <div class="ar-filter-main">
            <div>
                
                <div class="ar-segments" role="group" aria-label="Preset date ranges">
                    @foreach (['month' => 'This month', '7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'] as $key => $label)
                        <a href="{{ route('admin.reports.index', ['period' => $key]) }}"
                            class="ar-segment {{ $period === (string) $key ? 'is-active' : '' }}"
                            @if ($period === (string) $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="ar-date-display"><span>Selected dates</span><strong>{{ \Carbon\Carbon::parse($fromDate)->format('M d, Y') }} –
                    {{ \Carbon\Carbon::parse($toDate)->format('M d, Y') }}</strong></div>
        </div>
        <details class="ar-custom-dates" @if ($period === 'custom') open @endif>
            <summary>Custom dates @if ($period === 'custom')
                    <span class="ar-custom-active">Active</span>
                @endif
            </summary>
            <form method="GET" action="{{ route('admin.reports.index') }}" class="ar-date-form">
                <input type="hidden" name="period" value="custom">
                <label for="ar-from"><span>From</span><input type="date" name="from" id="ar-from"
                        value="{{ old('from', $fromDate) }}" required></label>
                <label for="ar-to"><span>To</span><input type="date" name="to" id="ar-to"
                        value="{{ old('to', $toDate) }}" required></label>
                <button type="submit" class="ar-button ar-button-primary">Apply dates</button>
            </form>
            <small>Choose up to 366 days.</small>
        </details>
        @if ($errors->has('period') || $errors->has('from') || $errors->has('to'))
            <div class="ar-error" role="alert">
                @foreach (['period', 'from', 'to'] as $field)
                    @error($field)
                        <p>{{ $message }}</p>
                    @enderror
                @endforeach
            </div>
        @endif
    </section>

    <section class="a-panel cc-report-summary" aria-labelledby="cc-revenue-title">
        <div class="ar-section-heading">
            <div><h2 id="cc-revenue-title">Sales overview</h2><p>By payment date</p></div>
        </div>
        <div class="cc-revenue-grid">
            <article class="cc-report-metric cc-revenue-primary"><span>Paid revenue</span><strong>₱{{ number_format($paidSales, 2) }}</strong><small>Includes delivery fees</small></article>
            <article class="cc-report-metric"><span>Paid product sales</span><strong>₱{{ number_format($grossProductSales, 2) }}</strong><small>Excludes delivery fees</small></article>
            <article class="cc-report-metric"><span>Paid orders</span><strong>{{ number_format($paidOrders) }}</strong></article>
        </div>
        <div class="cc-channel-grid" aria-label="Paid revenue by channel">
            <div><span>Online sales</span><strong>₱{{ number_format($onlinePaidSales, 2) }}</strong></div>
            <div><span>Walk-in sales</span><strong>₱{{ number_format($walkinPaidSales, 2) }}</strong></div>
        </div>
    </section>

    <section class="a-panel cc-report-summary cc-margin-summary" aria-labelledby="cc-margin-title">
        <div class="ar-section-heading">
            <div><h2 id="cc-margin-title">Profit breakdown</h2><p>Paid, fulfilled orders with saved costs</p></div>
        </div>
        <div class="cc-profit-equation">
            <article class="cc-report-metric"><span>Costed product sales</span><strong>{{ '₱' . number_format($costing['costedRevenue'], 2) }}</strong><small>Excludes delivery fees</small></article>
            <span class="cc-equation-symbol" aria-hidden="true">−</span>
            <article class="cc-report-metric"><span>Ingredient cost</span><strong>{{ $costing['ingredientCost'] === null ? '—' : '₱' . number_format($costing['ingredientCost'], 2) }}</strong><small>Saved at fulfillment</small></article>
            <span class="cc-equation-symbol" aria-hidden="true">=</span>
            <article class="cc-report-metric cc-profit-result"><span>Estimated gross profit</span><strong @class(['cc-negative-profit' => $costing['estimatedGrossProfit'] !== null && $costing['estimatedGrossProfit'] < 0])>{{ $costing['estimatedGrossProfit'] === null ? '—' : ($costing['estimatedGrossProfit'] < 0 ? '−₱' : '₱') . number_format(abs($costing['estimatedGrossProfit']), 2) }}</strong><small>Not net profit</small></article>
        </div>
        @php $eligibleCostOrders = $costing['costedOrders'] + $costing['missingCostOrders']; @endphp
        <div class="cc-coverage-line">
            <div><strong>Costing coverage</strong><span>{{ $costing['costedOrders'] }} costed / {{ $eligibleCostOrders }} paid, fulfilled orders</span></div>
            @if($eligibleCostOrders > 0)
                <progress aria-label="Costing coverage" value="{{ $costing['costedOrders'] }}" max="{{ $eligibleCostOrders }}">{{ $costing['costedOrders'] }} of {{ $eligibleCostOrders }}</progress>
            @endif
            <small>{{ $costing['missingCostOrders'] }} without saved costs · excluded from profit</small>
        </div>
        @if(!$costing['costedOrders'])<p class="cc-report-empty-note">No costed sales yet.</p>@endif
        <details class="cc-report-method"><summary>How profit is calculated</summary>
            <p>Costed product sales − saved ingredient costs. Base recipes only; excludes separate extras, removals and operating costs. Unknown costs are excluded. Later fulfillment can update the original payment period.</p>
        </details>
    </section>

    <div class="ar-grid cc-report-pairs">
        <section class="a-panel ar-panel cc-r-chart" aria-labelledby="ar-chart-title">
            <div class="ar-section-heading">
                <div>
                    <h2 id="ar-chart-title">Paid revenue trend</h2>
                    <p>By payment date · Last {{ $chartDays }} {{ $chartDays === 1 ? 'day' : 'days' }} of selected period</p>
                </div>
            </div>
            <details class="ar-chart-data">
                <summary><span>Daily sales</span><span>Show chart</span></summary>
                <div class="a-table-wrap" tabindex="0" role="region" aria-label="Daily paid sales">
                    <table class="a-table">
                        <thead>
                            <tr>
                                <th scope="col">Day</th>
                                <th scope="col">Paid sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daily as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td>₱{{ number_format($row['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @if (!$chartHasSales)
                <p class="ar-chart-empty">No paid sales in the displayed days.</p>
            @else
                <div class="ar-chart" tabindex="0" role="img"
                    aria-label="Daily received sales for the displayed days. Select Daily sales for exact amounts.">
                    @foreach ($daily as $row)
                        <div class="ar-chart-col" title="{{ $row['label'] }}: ₱{{ number_format($row['amount'], 2) }}">
                            <div class="ar-bar-track"><span class="ar-bar" aria-hidden="true"
                                    data-report-bar-height data-percent="{{ round(($row['amount'] / $maxDaily) * 100, 2) }}"></span></div>
                            <span class="ar-bar-label">{{ $row['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="a-panel ar-panel cc-r-top" aria-labelledby="ar-top-title">
            <div class="ar-section-heading">
                <div>
                    <h2 id="ar-top-title">Top-selling products</h2>
                    <p>Paid sales · online &amp; walk-in</p>
                </div>
            </div>
            @if (count($topProducts))
                <table class="cc-r-ranking" aria-labelledby="ar-top-title">
                    <thead>
                        <tr><th scope="col">Product</th><th scope="col">Units sold</th><th scope="col">Sales</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($topProducts as $item)
                            <tr>
                                <th scope="row">
                                    <div class="cc-r-product">
                                        <span class="ar-rank">{{ $loop->iteration }}</span>
                                        <div>
                                            {{ $item->name }}
                                            <div class="ar-product-meter" aria-hidden="true">
                                                <span data-report-bar-width data-percent="{{ round(((int) $item->units_sold / $highestUnits) * 100, 2) }}"></span>
                                            </div>
                                        </div>
                                    </div>
                                </th>
                                <td>{{ number_format((int) $item->units_sold) }}</td>
                                <td>₱{{ number_format((float) $item->product_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="a-empty"><strong>No paid product sales in this period</strong></div>
            @endif
        </section>

        <section class="a-panel ar-panel cc-r-method" aria-labelledby="ar-method-title">
            <div class="ar-section-heading">
                <h2 id="ar-method-title">Payment methods</h2>
                <p>By payment date</p>
            </div>
            @if (count($methods))
                <table class="cc-r-payments" aria-labelledby="ar-method-title">
                    <thead>
                        <tr><th scope="col">Method</th><th scope="col">Payments</th><th scope="col">Amount</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($methods as $method)
                            <tr>
                                <th scope="row">{{ $method->payment_method }}</th>
                                <td>{{ number_format((int) $method->transactions) }}</td>
                                <td>₱{{ number_format((float) $method->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="a-empty"><strong>No paid transactions in this period</strong></div>
            @endif
            <div class="cc-report-payment-total"><span>Total paid revenue</span><strong>₱{{ number_format($paidSales, 2) }}</strong></div>
            <p class="ar-panel-note">Online GCash is simulated. No funds are transferred.</p>
        </section>

        <section class="a-panel ar-panel cc-r-status" aria-labelledby="ar-status-title">
            <div class="ar-section-heading">
                <h2 id="ar-status-title">Order statuses</h2>
                <p>By order date</p>
            </div>
            <dl class="cc-r-status-list">
                @foreach ($statuses as $row)
                    <div><dt>{{ $row['name'] }}</dt><dd>{{ number_format($row['count']) }}</dd></div>
                @endforeach
            </dl>
            <div class="cc-order-summary cc-report-order-stats" aria-label="Order statistics">
                <div><span>Orders placed</span><strong>{{ number_format($totalOrders) }}</strong></div>
                <div><span>Pending payments</span><strong>{{ number_format($pendingPayments) }}</strong></div>
                <div><span>Order value</span><strong>₱{{ number_format($orderValue, 2) }}</strong></div>
                <div><span>Average order value</span><strong>₱{{ number_format($averageOrder, 2) }}</strong></div>
            </div>
            <p class="ar-panel-note">Order value includes unpaid orders and excludes cancellations.</p>
        </section>
    </div>

    <div class="ar-grid cc-paid-channel-grid">
        @foreach ([
            ['key' => 'online', 'title' => 'Recent paid online orders', 'rows' => $recentOnlinePaid, 'walkin' => false],
            ['key' => 'walkin', 'title' => 'Recent walk-in sales', 'rows' => $recentWalkinPaid, 'walkin' => true],
        ] as $channel)
            <section class="a-panel ar-panel cc-paid-channel" aria-labelledby="ar-paid-{{ $channel['key'] }}">
                <div class="ar-section-heading">
                    <div>
                        <h2 id="ar-paid-{{ $channel['key'] }}">{{ $channel['title'] }}</h2>
                    </div>
                </div>
                @if ($channel['rows']->isEmpty())
                    <div class="a-empty"><strong>No paid transactions in this period</strong></div>
                @else
                    <div class="a-table-wrap" tabindex="0" role="region" aria-labelledby="ar-paid-{{ $channel['key'] }}">
                        <table class="a-table cc-paid-channel-table">
                            <thead>
                                <tr>
                                    <th scope="col">Order / paid on</th>
                                    <th scope="col">Method</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($channel['rows'] as $payment)
                                    <tr>
                                        <td>
                                            <a class="ar-text-link" href="{{ $channel['walkin'] ? route('admin.pos.show', $payment->order_id) : route('admin.orders.show', $payment->order_id) }}" aria-label="View order CP-{{ $payment->order_id }}">#CP-{{ $payment->order_id }} ↗</a>
                                            @unless ($channel['walkin'])
                                                <span class="cc-paid-customer">{{ $payment->customer_name ?? 'Customer unavailable' }}</span>
                                            @endunless
                                            <small>{{ \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y · h:i A') }}</small>
                                        </td>
                                        <td>{{ $payment->payment_method }}</td>
                                        <td><span class="a-status status-{{ strtolower($payment->order_status) }}">{{ $channel['walkin'] && $payment->order_status === 'Delivered' ? 'Served' : $payment->order_status }}</span></td>
                                        <td><strong>₱{{ number_format((float) $payment->total_amount, 2) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <div class="cc-paid-channel-footer">
                    <span>{{ $channel['rows']->count() }} displayed {{ $channel['rows']->count() === 1 ? 'transaction' : 'transactions' }}</span>
                    <div><small>Displayed total</small><strong>₱{{ number_format((float) $channel['rows']->sum('total_amount'), 2) }}</strong></div>
                </div>
            </section>
        @endforeach
    </div>
    <p class="ar-footnote">Sales use the payment date. Orders use the order date.</p>
    <script src="{{ asset('js/admin-reports.js') }}" defer></script>
@endsection
