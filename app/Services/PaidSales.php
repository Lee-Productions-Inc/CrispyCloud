<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PaidSales
{
    /** One recorded paid transaction per order, assigned to its first dated paid payment. */
    public function query(?CarbonInterface $from = null, ?CarbonInterface $to = null): Builder
    {
        $query = DB::table('payments as p')
            ->join('orders as o', 'o.order_id', '=', 'p.order_id')
            ->whereIn('o.order_type', ['Delivery', 'Walk-in'])
            ->where('o.order_status', '!=', 'Cancelled')
            ->where('p.payment_status', 'Paid')
            ->whereNotNull('p.payment_date')
            ->whereNotExists(function ($earlier) {
                $earlier->selectRaw('1')->from('payments as previous')
                    ->whereColumn('previous.order_id', 'p.order_id')
                    ->where('previous.payment_status', 'Paid')
                    ->whereNotNull('previous.payment_date')
                    ->where(function ($q) {
                        $q->whereColumn('previous.payment_date', '<', 'p.payment_date')
                            ->orWhere(function ($sameDate) {
                                $sameDate->whereColumn('previous.payment_date', '=', 'p.payment_date')
                                    ->whereColumn('previous.payment_id', '<', 'p.payment_id');
                            });
                    });
            });
        if ($from !== null) $query->where('p.payment_date', '>=', $from);
        if ($to !== null) $query->where('p.payment_date', '<=', $to);
        return $query;
    }

    public function orderIds(?CarbonInterface $from = null, ?CarbonInterface $to = null): Builder
    {
        return $this->query($from, $to)->select('o.order_id');
    }
}
