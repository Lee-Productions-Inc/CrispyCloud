<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Order;
use App\Services\ProductSalesRanking;
use App\Services\PaidSales;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $period = $request->query('period', 'month');
        $periods = ['month' => 'This month', '7' => 'Last 7 days', '30' => 'Last 30 days'];
        if (!is_string($period) || !array_key_exists($period, $periods)) $period = 'month';
        $periodLabel = $periods[$period];
        $today = now()->startOfDay();
        $to = $today->copy()->endOfDay();
        $from = $period === 'month' ? $today->copy()->startOfMonth() : $today->copy()->subDays((int) $period - 1);
        $dateLabel = $from->format('M j, Y') . ' – ' . $to->format('M j, Y');
        $sales = app(PaidSales::class);
        $paidSales = (float) $sales->query($from, $to)->sum('o.total_amount');
        $costing = app(\App\Services\IngredientSalesSummary::class)->summarize($from, $to);

        $totalOrders = Order::count();
        $totalCustomers = User::count();

        $activeOrders = Order::where('order_type', 'Delivery')->whereIn('order_status', [
            'Preparing',
        ])->count();

        $recentOrders = Order::with(['customer', 'items', 'payment'])
            ->where('order_type', 'Delivery')
            ->prioritizePreparing()
            ->limit(6)
            ->get();

        $lowStock = Ingredient::query()
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('current_stock')
            ->limit(6)
            ->get();

        $topProducts = app(ProductSalesRanking::class)->top(5, $from, $to);
        $dayTotals = $sales->query($from, $to)
            ->selectRaw('DATE(p.payment_date) as paid_day, SUM(o.total_amount) as amount')
            ->groupByRaw('DATE(p.payment_date)')
            ->pluck('amount', 'paid_day');

        $dailyValues = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $dailyValues[] = [
                'label' => $day->format('M j'),
                'date' => $day->format('M j'),
                'value' => (float) ($dayTotals[$day->format('Y-m-d')] ?? 0),
            ];
        }
        $periodSales = array_sum(array_column($dailyValues, 'value'));
        $peak = max(1.0, ...array_column($dailyValues, 'value'));
        $rawStep = $peak / 4;
        $magnitude = pow(10, floor(log10($rawStep)));
        $step = 10 * $magnitude;
        foreach ([1, 2, 2.5, 5, 10] as $factor) {
            if ($factor * $magnitude >= $rawStep) {
                $step = $factor * $magnitude;
                break;
            }
        }
        $maxValue = 4 * $step;
        // Reserve space for the widest currency label, without cropping the SVG.
        $chartLeft = max(65, 18 + 7 * max(strlen(number_format($maxValue, 0)), strlen(number_format($step, $step == floor($step) ? 0 : 2))));
        $chartRight = 596;
        $intervals = max(1, count($dailyValues) - 1);
        $labelEvery = max(1, (int) ceil($intervals / 6));
        $chartPoints = [];
        foreach ($dailyValues as $index => $day) {
            $x = count($dailyValues) === 1 ? ($chartLeft + $chartRight) / 2 : $chartLeft + $index * ($chartRight - $chartLeft) / $intervals;
            $y = 194 - ($day['value'] / $maxValue) * 145;
            $chartPoints[] = ['x' => round($x, 2), 'y' => round($y, 2), 'value' => $day['value']];
        }
        $chartPolyline = implode(' ', array_map(fn ($point) => $point['x'] . ',' . $point['y'], $chartPoints));

        return view('admin.dashboard', compact(
            'paidSales', 'costing', 'period', 'periods', 'periodLabel', 'dateLabel', 'totalOrders', 'totalCustomers',
            'activeOrders', 'recentOrders', 'lowStock', 'topProducts', 'dailyValues', 'periodSales', 'maxValue',
            'chartPoints', 'chartPolyline', 'chartLeft', 'chartRight', 'labelEvery'
        ));
    }
}
