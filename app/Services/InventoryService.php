<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\Product;
use App\Models\InventoryLedger;
use Illuminate\Support\Collection;

class InventoryService
{
    /**
     * Record a sale transaction.
     */
    public function recordSale(Shop $shop, string $productName, int $quantity): array
    {
        $product = Product::findOrCreateForShop($shop, $productName);

        // Check if we have enough stock
        if ($product->current_stock < $quantity) {
            return [
                'success' => false,
                'message' => "Not enough stock! You have {$product->current_stock} {$product->unit} of {$product->name}.",
                'product' => $product,
            ];
        }

        $product->recordSale($quantity);

        $response = [
            'success' => true,
            'message' => "Sale recorded: {$quantity} {$product->name}. Stock: {$product->current_stock} {$product->unit}",
            'product' => $product->fresh(),
        ];

        // Add low stock warning if applicable
        if ($product->isLowStock()) {
            $response['warning'] = "⚠️ Low stock alert: {$product->name} is below {$product->low_stock_threshold} {$product->unit}!";
        }

        return $response;
    }

    /**
     * Record a restock transaction.
     */
    public function recordRestock(Shop $shop, string $productName, int $quantity): array
    {
        $product = Product::findOrCreateForShop($shop, $productName);
        $product->recordRestock($quantity);

        return [
            'success' => true,
            'message' => "Restock recorded: {$quantity} {$product->name}. Stock: {$product->current_stock} {$product->unit}",
            'product' => $product->fresh(),
        ];
    }

    /**
     * Get stock summary for a shop.
     */
    public function getStockSummary(Shop $shop, ?string $productName = null): string
    {
        if ($productName) {
            $product = $shop->products()->where('name', 'like', "%{$productName}%")->first();
            if ($product) {
                return "{$product->name}: {$product->current_stock} {$product->unit}";
            }
            return "Product '{$productName}' not found in your inventory.";
        }

        $products = $shop->products()->orderBy('name')->get();

        if ($products->isEmpty()) {
            return "Your inventory is empty. Add products by texting: 'Add 50 bread'";
        }

        $lines = ["📦 Stock Summary:"];
        foreach ($products as $product) {
            $status = $product->isLowStock() ? '⚠️' : '✅';
            $lines[] = "- {$product->name}: {$product->current_stock} {$product->unit} {$status}";
        }

        return implode("\n", $lines);
    }

    /**
     * Get products that are low on stock.
     */
    public function getLowStockProducts(Shop $shop): Collection
    {
        return $shop->products()->lowStock()->get();
    }

    /**
     * Add a new product to the shop.
     */
    public function addProduct(Shop $shop, string $productName, int $initialStock = 0, string $unit = 'units'): Product
    {
        return Product::findOrCreateForShop($shop, $productName, $unit);
    }
}
