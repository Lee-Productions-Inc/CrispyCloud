@extends('layouts.admin')
@section('title', 'Manage Order #' . $order->order_id)
@section('content')
@php
    $isPaid = $order->payment?->payment_status === 'Paid';
    $isCod = $order->payment?->payment_method === 'COD';
    $canMarkPaid = $order->payment && !$isPaid && $order->payment->payment_status === 'Pending'
        && !$order->hasPendingCancellation() && $order->order_status !== 'Cancelled' && (!$isCod || $order->order_status === 'Delivered');
@endphp

<div class="a-page-head a-om-head">
    <div>
        <h1>Order #CP-{{ $order->order_id }}</h1>
        <p>Placed {{ $order->order_date?->format('F j, Y · h:i A') }}</p>
    </div>
    <a class="a-btn-secondary" href="{{ route('admin.orders.index') }}">← All orders</a>
</div>

@if($errors->any())
    <div class="a-om-validation" role="alert">
        <strong>Changes were not saved.</strong>
        <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    </div>
@endif

<div class="a-om-summary" aria-label="Order summary">
    <div><span>Order progress</span><span class="a-status status-{{ strtolower(str_replace(' ', '-', $order->order_status)) }}">{{ $order->order_status }}</span></div>
    <div><span>Payment</span><span class="a-om-payment {{ $isPaid ? 'is-paid' : 'is-pending' }}">{{ $order->payment?->payment_status ?? 'Not recorded' }}</span></div>
    <div><span>Order total</span><strong>₱{{ number_format((float) $order->total_amount, 2) }}</strong></div>
</div>

<div class="a-detail-grid a-om-grid">
    <div class="a-detail-stack">
        @if($order->cancellation_request_status)
        <section class="a-panel a-om-status-panel" aria-labelledby="cancellation-title">
            <div class="a-panel-header"><h2 id="cancellation-title">{{ $order->hasPendingCancellation() ? 'Cancellation requested' : 'Cancellation record' }}</h2></div>
            <dl class="a-description">
                <div><dt>Decision</dt><dd>{{ $order->cancellation_request_status === 'Approved' && $isCod ? 'Cancelled by customer' : $order->cancellation_request_status }}</dd></div>
                <div><dt>Customer reason</dt><dd class="break-words">{{ $order->cancellation_reason }}</dd></div>
                <div><dt>Requested</dt><dd>{{ $order->cancellation_requested_at?->format('M d, Y · h:i A') ?? '—' }}</dd></div>
                @if($order->cancellation_resolved_at)<div><dt>Resolved</dt><dd>{{ $order->cancellation_resolved_at->format('M d, Y · h:i A') }}</dd></div>@endif
            </dl>
            @if($order->hasPendingCancellation())
                <p class="a-om-info">Resolve before fulfillment. Approval does not issue a refund.</p>
                <form method="POST" action="{{ route('admin.orders.cancellation.update', $order->order_id) }}" class="a-om-form">
                    @csrf @method('PATCH')
                    <div class="flex flex-wrap gap-2">
                        <button class="a-om-button a-om-button--primary" name="decision" value="Approved" type="submit">Approve cancellation</button>
                        <button class="a-btn-secondary" name="decision" value="Declined" type="submit">Decline request</button>
                    </div>
                </form>
            @elseif(!$isCod && $order->cancellation_request_status === 'Approved')
                <p class="a-om-hint">Refunds are handled externally; none is confirmed here.</p>
            @endif
        </section>
        @endif
        @if(!$order->hasPendingCancellation() && !in_array($order->order_status, ['Delivered', 'Cancelled'], true))
        <section class="a-panel a-om-status-panel">
            <div class="a-panel-header"><h2>Update order status</h2></div>
            @include('admin.orders.partials.status-form', ['order' => $order, 'context' => 'show'])
        </section>
        @endif

        <section class="a-panel">
            <div class="a-panel-header"><h2>Payment</h2></div>
            <dl class="a-description">
                <div><dt>Method</dt><dd>{{ $order->payment?->payment_method ?? 'Not recorded' }}</dd></div>
                <div><dt>Status</dt><dd>{{ $order->payment?->payment_status ?? 'Not recorded' }}</dd></div>
                @if($order->payment?->reference_number)
                    <div><dt>Reference</dt><dd>{{ $order->payment->reference_number }} <small class="a-om-ref-note">(simulated payment)</small></dd></div>
                @endif
                @if($order->payment?->payment_date)
                    <div><dt>Recorded at</dt><dd>{{ $order->payment->payment_date->format('M d, Y · h:i A') }}</dd></div>
                @endif
            </dl>
            @if($isPaid)
                @if($order->payment?->payment_method === 'GCash')
                    @if($order->order_status === 'Cancelled')
                        <p class="a-om-hint">Cancelled: excluded from sales.</p>
                    @endif
                @else
                    <div class="a-om-info a-om-info--success">Cash collected.</div>
                @endif
            @elseif($canMarkPaid)
                <form method="POST" action="{{ route('admin.orders.payment.paid', $order->order_id) }}" class="a-om-form a-om-payment-form">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="a-om-button a-om-button--primary">Mark as paid</button>
                    <p class="a-om-hint">{{ $isCod ? 'Record only cash actually received.' : 'Record the demo payment.' }}</p>
                </form>
            @elseif($order->payment?->payment_status === 'Pending' && $isCod && $order->order_status !== 'Cancelled')
                <p class="a-om-info">Collect COD payment after delivery.</p>
            @else

            @endif
        </section>

        <section class="a-panel">
            <div class="a-panel-header"><h2>Order items & customizations</h2></div>
            @forelse($order->items as $item)
                <div class="a-line-item">
                    <div>
                        <strong>{{ $item->quantity }} × {{ $item->product?->name ?? 'Product' }}</strong>
                        <small>Base ₱{{ number_format((float) $item->unit_price, 2) }} each</small>
                        @if($item->customizations->isNotEmpty())
                            <p class="a-detail-caption">Add-ons: {{ $item->customizations->map(fn($c) => $c->addon_quantity . ' × ' . ($c->addOn?->name ?? 'Extra') . ' per item')->implode(', ') }}</p>
                        @endif
                        @if($item->removals->isNotEmpty())
                            <p class="a-detail-caption">Without: {{ $item->removals->map(fn($r) => $r->component?->component_name ?? 'Component')->implode(', ') }}</p>
                        @endif
                        @if($item->item_notes)
                            <p class="a-detail-caption">Instructions: {{ $item->item_notes }}</p>
                        @endif
                    </div>
                    <strong>₱{{ number_format((float) $item->subtotal, 2) }}</strong>
                </div>
            @empty
                <p class="a-om-info">No order items found.</p>
            @endforelse
            <div class="a-order-total"><span>Order total</span><strong>₱{{ number_format((float) $order->total_amount, 2) }}</strong></div>
        </section>
    </div>

    <aside class="a-detail-stack">
        <section class="a-panel">
            <h2>Customer information</h2>
            <dl class="a-description">
                <div><dt>Name</dt><dd>{{ $order->customer?->full_name ?? 'Unavailable' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $order->customer?->email ?? 'Unavailable' }}</dd></div>
                <div><dt>Account phone</dt><dd>{{ $order->customer?->phone_number ?: 'Not saved' }}</dd></div>
            </dl>
        </section>
        <section class="a-panel">
            <h2>Delivery details</h2>
            <dl class="a-description">
                <div><dt>Recorded status</dt><dd>{{ $order->delivery?->tracking_status ?? 'Unavailable' }}</dd></div>
                @if($order->delivery?->actual_delivery_time)
                    <div><dt>Delivered at</dt><dd>{{ $order->delivery->actual_delivery_time->format('M d, Y · h:i A') }}</dd></div>
                @endif
                <div><dt>Recipient</dt><dd>{{ $order->delivery?->recipient_name ?? 'Not recorded' }}</dd></div>
                <div><dt>Delivery phone</dt><dd>{{ $order->delivery?->recipient_phone ?? 'Not recorded' }}</dd></div>
                <div><dt>Address</dt><dd>{{ collect([$order->delivery?->address_line, $order->delivery?->city, $order->delivery?->postal_code])->filter()->implode(', ') ?: 'Not recorded' }}</dd></div>
            </dl>
        </section>
    </aside>
</div>
@endsection
