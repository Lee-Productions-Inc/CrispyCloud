<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\OrderCancellationReason;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderCancellationController extends Controller
{
    public function cancel(Request $request, int $order): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', Rule::in(array_keys(OrderCancellationReason::OPTIONS))],
            'other_reason' => ['exclude_unless:reason,other', 'required', 'string', 'min:3', 'max:250'],
        ], [], ['other_reason' => 'custom reason']);
        if ($validator->fails()) {
            throw ValidationException::withMessages(['cancel' => $validator->errors()->first()]);
        }
        $data = $validator->validated();
        $reason = $data['reason'] === 'other' ? trim($data['other_reason']) : OrderCancellationReason::OPTIONS[$data['reason']];
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['cancel' => 'Enter at least 3 characters for the reason.']);
        }

        $direct = DB::transaction(function () use ($order, $reason): bool {
            $record = Order::query()->where('customer_id', Auth::guard('web')->id())
                ->where('order_type', 'Delivery')->lockForUpdate()->findOrFail($order);
            if ($record->order_status !== 'Preparing' || $record->cancellation_request_status !== null) {
                throw ValidationException::withMessages(['cancel' => 'This order is no longer eligible for a new cancellation request.']);
            }
            $payment = $record->payment()->lockForUpdate()->first();
            $direct = $payment?->payment_method === 'COD' && $payment?->payment_status === 'Pending';
            $paidGcash = $payment?->payment_method === 'GCash' && $payment?->payment_status === 'Paid';
            if (!$direct && !$paidGcash) {
                throw ValidationException::withMessages(['cancel' => 'This payment needs review. Contact the store for assistance.']);
            }
            $delivery = $record->delivery()->lockForUpdate()->first();
            if (!$delivery || $delivery->tracking_status !== 'Preparing' || DB::table('order_stock_deductions')->where('order_id', $order)->exists()) {
                throw ValidationException::withMessages(['cancel' => 'This order needs manual review before cancellation.']);
            }
            $record->cancellation_reason = $reason;
            $record->cancellation_request_status = $direct ? 'Approved' : 'Pending';
            $record->cancellation_requested_at = now();
            if ($direct) {
                $record->cancellation_resolved_at = now();
                $record->order_status = 'Cancelled';
                $delivery->tracking_status = 'Cancelled';
                $delivery->save();
            }
            $record->save();
            return $direct;
        });

        return redirect()->route('customer.orders.index', ['filter' => $direct ? 'past' : 'active'])
            ->with('order_cancelled', $direct ? 'Order #CP-' . $order . ' was cancelled successfully.' : 'Cancellation request sent for order #CP-' . $order . '. Awaiting seller review.');
    }
}
