@php
    $canRequest = $order->order_type === 'Delivery' && $order->order_status === 'Preparing' && $order->cancellation_request_status === null;
    $directCancel = $canRequest && $order->payment?->payment_method === 'COD'
        && $order->payment?->payment_status === 'Pending';
    $contactCancel = $canRequest && $order->payment?->payment_method === 'GCash' && $order->payment?->payment_status === 'Paid';
    $cancelId = 'cco-cancel-' . $order->order_id;
@endphp

@unless($hideCancellationStatus ?? false)
    @include('customer.orders.partials.cancellation-status', ['order' => $order])
@endunless
@if($directCancel || $contactCancel)
    @once
        @push('head')
            <link rel="stylesheet" href="{{ asset('css/customer-cancellation.css') }}">
            <script src="{{ asset('js/customer-cancellation.js') }}" defer></script>
        @endpush
    @endonce
    <button type="button" class="cco-button cco-button--danger-outline" data-cco-cancel-open="{{ $cancelId }}"
            aria-haspopup="dialog" aria-controls="{{ $cancelId }}">{{ $directCancel ? 'Cancel order' : 'Request cancellation' }}</button>
    <dialog id="{{ $cancelId }}" class="cco-cancellation-dialog" aria-labelledby="{{ $cancelId }}-title" data-cco-cancel-dialog>
        <form class="cco-cancellation-inner" data-cco-cancel-form method="POST" action="{{ route('customer.orders.cancel', $order->order_id) }}">
            @csrf
            @method('PATCH')
            <div class="cco-cancellation-head">
                <div><h2 id="{{ $cancelId }}-title">{{ $directCancel ? 'Cancel order' : 'Request cancellation' }}</h2>
                    <p>Order #CP-{{ $order->order_id }} · {{ $order->payment?->payment_method }} · {{ $order->payment?->payment_status }}</p></div>
                <button type="button" class="cco-cancellation-close" data-cco-cancel-close aria-label="Close cancellation dialog">×</button>
            </div>
            <fieldset>
                <legend>Reason for cancellation</legend>
                @foreach(\App\Support\OrderCancellationReason::OPTIONS as $value => $label)
                    <label class="cco-cancellation-option"><input type="radio" name="reason" value="{{ $value }}" required> <span>{{ $label }}</span></label>
                @endforeach
            </fieldset>
            <label class="cco-cancellation-other" data-cco-other hidden>
                <span>Specify your reason (required)</span>
                <textarea name="other_reason" rows="3" minlength="3" maxlength="250" disabled placeholder="Enter your reason"></textarea>
                <small data-cco-count>0/250 characters</small>
            </label>
            @if($directCancel)
                <p class="cco-cancellation-note">This unpaid COD order will be cancelled and cannot be restored.</p>
            @else
                <p class="cco-cancellation-note">The seller must review your request before fulfillment. Refunds are handled outside CrispyCloud.</p>
            @endif
            <div class="cco-cancellation-actions">
                <button type="button" class="cco-button cco-button--outline" data-cco-cancel-close>Go back</button>
                <button type="submit" class="cco-button cco-button--primary">{{ $directCancel ? 'Confirm cancellation' : 'Submit request' }}</button>
            </div>
        </form>
    </dialog>
@endif
