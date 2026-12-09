<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class IngredientSalesSummary
{
    public function orders($from, $to): Builder
    {
        $items = DB::table('order_items')->select('order_id')->selectRaw('SUM(subtotal) as product_revenue')->groupBy('order_id');

        return DB::table('orders as o')
            ->leftJoin('order_stock_deductions as d', 'd.order_id', '=', 'o.order_id')
            ->leftJoinSub($items, 'items', 'items.order_id', '=', 'o.order_id')
            ->where('o.order_status', 'Delivered')
            ->whereIn('o.order_id', app(PaidSales::class)->orderIds($from, $to));
    }

    public function summarize($from, $to): array
    {
        $eligible = $this->orders($from, $to);
        $known = (clone $eligible)->whereNotNull('d.total_ingredient_cost')->whereNotNull('items.product_revenue');
        $costedOrders = $known->count();
        $missingCostOrders = $eligible->count() - $costedOrders;
        $costedRevenue = (float) $known->sum('items.product_revenue');
        $ingredientCost = (float) $known->sum('d.total_ingredient_cost');

        return [
            'costedOrders' => $costedOrders,
            'missingCostOrders' => $missingCostOrders,
            'costedRevenue' => $costedRevenue,
            'ingredientCost' => $costedOrders ? $ingredientCost : null,
            'estimatedGrossProfit' => $costedOrders ? $costedRevenue - $ingredientCost : null,
        ];
    }
}
