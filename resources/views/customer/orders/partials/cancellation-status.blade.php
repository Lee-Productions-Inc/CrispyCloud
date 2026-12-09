@if($order->cancellation_request_status)
    @once
        @push('head')
            <link rel="stylesheet" href="{{ asset('css/customer-cancellation.css') }}">
        @endpush
    @endonce
    <div class="cco-cancel-status cco-cancel-status--{{ strtolower($order->cancellation_request_status) }}" role="status">
        <strong>{{ match($order->cancellation_request_status) {
            'Pending' => 'Cancellation requested',
            'Approved' => 'Cancellation approved',
            'Declined' => 'Cancellation declined',
            default => 'Cancellation record',
        } }}</strong>
        @if($order->cancellation_request_status === 'Pending')<p>Awaiting seller review.</p>@endif
        <p><span>Reason:</span> {{ $order->cancellation_reason }}</p>
        @if($order->cancellation_request_status === 'Approved' && $order->payment?->payment_method === 'GCash')
            <p>Contact the seller for any refund. No refund is confirmed here.</p>
        @endif
    </div>
@endif
