<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderCancellationReviewController extends Controller
{
    public function update(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['Approved', 'Declined'])]]);
        DB::transaction(function () use ($order, $data): void {
            $record = Order::query()->where('order_type', 'Delivery')->lockForUpdate()->findOrFail($order);
            if (!$record->hasPendingCancellation()) {
                throw ValidationException::withMessages(['decision' => 'This cancellation request is no longer pending.']);
            }
            $payment = $record->payment()->lockForUpdate()->first();
            $delivery = $record->delivery()->lockForUpdate()->first();
            if ($payment?->payment_method !== 'GCash' || $payment?->payment_status !== 'Paid'
                || !$delivery || $delivery->tracking_status !== 'Preparing'
                || DB::table('order_stock_deductions')->where('order_id', $order)->exists()) {
                throw ValidationException::withMessages(['decision' => 'This order needs manual review before resolving the request.']);
            }
            $record->cancellation_request_status = $data['decision'];
            $record->cancellation_resolved_at = now();
            if ($data['decision'] === 'Approved') {
                $record->order_status = 'Cancelled';
                $delivery->tracking_status = 'Cancelled';
                $delivery->save();
            }
            $record->save();
        });
        return redirect()->route('admin.orders.show', $order)->with('success',
            $data['decision'] === 'Approved' ? 'Cancellation approved. Any applicable refund must be coordinated externally.' : 'Cancellation declined. The order can now be fulfilled.');
    }
}
