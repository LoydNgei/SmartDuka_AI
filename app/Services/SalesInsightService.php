<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\InventoryLedger;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalesInsightService
{
    /**
     * Get today's sales summary for a shop.
     */
    public function getTodaySummary(Shop $shop): string
    {
        $today = Carbon::today();

        $sales = InventoryLedger::where('shop_id', $shop->id)
            ->where('type', 'sale')
            ->whereDate('created_at', $today)
            ->with('product')
            ->get();

        if ($sales->isEmpty()) {
            return "📊 No sales recorded today yet. Text 'Sold 5 bread' to record a sale.";
        }

        // Group by product and sum quantities
        $productSales = $sales->groupBy('product_id')->map(function ($group) {
            return [
                'product' => $group->first()->product,
                'total_quantity' => $group->sum('quantity'),
            ];
        })->sortByDesc('total_quantity');

        $topSeller = $productSales->first();
        $totalItems = $productSales->sum('total_quantity');
        $totalProducts = $productSales->count();

        $lines = [
            "📊 Today's Sales Summary:",
            "🏆 Top seller: {$topSeller['product']->name} ({$topSeller['total_quantity']} {$topSeller['product']->unit})",
            "📦 Total items sold: {$totalItems}",
            "🛒 Products sold: {$totalProducts}",
        ];

        return implode("\n", $lines);
    }

    /**
     * Get weekly sales trends.
     */
    public function getWeeklyTrends(Shop $shop): array
    {
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();

        $dailySales = InventoryLedger::where('shop_id', $shop->id)
            ->where('type', 'sale')
            ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->selectRaw('DATE(created_at) as date, SUM(quantity) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date')
            ->toArray();

        return $dailySales;
    }

    /**
     * Simple demand prediction based on historical data.
     * "You usually sell X items on Fridays"
     */
    public function getPrediction(Shop $shop, ?string $productName = null): string
    {
        $dayOfWeek = Carbon::now()->format('l'); // e.g., "Friday"

        // Get average sales for this day of week over past 4 weeks
        $avgSales = InventoryLedger::where('shop_id', $shop->id)
            ->where('type', 'sale')
            ->whereRaw('DAYOFWEEK(created_at) = DAYOFWEEK(NOW())')
            ->where('created_at', '>=', Carbon::now()->subWeeks(4))
            ->with('product')
            ->get();

        if ($avgSales->isEmpty()) {
            return "📈 Not enough data yet for predictions. Keep recording sales!";
        }

        $grouped = $avgSales->groupBy('product_id')->map(function ($group) {
            return [
                'product' => $group->first()->product,
                'avg_quantity' => round($group->sum('quantity') / 4), // 4 weeks average
            ];
        })->sortByDesc('avg_quantity');

        $lines = ["📈 Prediction for {$dayOfWeek}:"];

        foreach ($grouped->take(3) as $item) {
            if ($item['avg_quantity'] > 0) {
                $lines[] = "- {$item['product']->name}: ~{$item['avg_quantity']} {$item['product']->unit}";
            }
        }

        // Add restock recommendation
        $lowStock = $shop->lowStockProducts();
        if ($lowStock->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "⚠️ Consider restocking: " . $lowStock->pluck('name')->join(', ');
        }

        return implode("\n", $lines);
    }

    /**
     * Get best selling products over a period.
     */
    public function getBestSellers(Shop $shop, int $days = 7, int $limit = 5): array
    {
        return InventoryLedger::where('shop_id', $shop->id)
            ->where('type', 'sale')
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->selectRaw('product_id, SUM(quantity) as total_sold')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit($limit)
            ->with('product')
            ->get()
            ->map(function ($item) {
                return [
                    'product' => $item->product->name,
                    'total_sold' => $item->total_sold,
                ];
            })
            ->toArray();
    }
}
