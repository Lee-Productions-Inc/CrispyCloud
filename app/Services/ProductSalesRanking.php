<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductSalesRanking
{
    /** Recorded paid, non-cancelled product sales across both sales channels. */
    public function top(int $limit, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        return DB::table('order_items as oi')
            ->join('orders as o', 'oi.order_id', '=', 'o.order_id')
            ->join('products as pr', 'oi.product_id', '=', 'pr.product_id')
            ->whereIn('o.order_type', ['Delivery', 'Walk-in'])
            ->where('o.order_status', '!=', 'Cancelled')
            ->whereIn('o.order_id', app(PaidSales::class)->orderIds($from, $to))
            ->select('pr.product_id', 'pr.name')
            ->selectRaw("SUM(oi.quantity) as units_sold, SUM(oi.subtotal) as product_value")
            ->groupBy('pr.product_id', 'pr.name')
            ->orderByDesc('units_sold')
            ->orderBy('pr.product_id')
            ->limit($limit)
            ->get();
    }
}
