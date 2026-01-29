<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'name',
        'sku',
        'unit',
        'price',
        'current_stock',
        'low_stock_threshold',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'current_stock' => 'integer',
        'low_stock_threshold' => 'integer',
    ];

    /**
     * Get the shop that owns this product.
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Get all inventory ledger entries for this product.
     */
    public function inventoryLedgers(): HasMany
    {
        return $this->hasMany(InventoryLedger::class);
    }

    /**
     * Scope: Products that are low on stock.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw('current_stock <= low_stock_threshold');
    }

    /**
     * Check if this product is low on stock.
     */
    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->low_stock_threshold;
    }

    /**
     * Record a sale and update stock.
     */
    public function recordSale(int $quantity, ?string $notes = null): InventoryLedger
    {
        $this->decrement('current_stock', $quantity);
        $this->refresh();

        return $this->inventoryLedgers()->create([
            'shop_id' => $this->shop_id,
            'type' => 'sale',
            'quantity' => $quantity,
            'stock_after' => $this->current_stock,
            'notes' => $notes,
        ]);
    }

    /**
     * Record a restock and update stock.
     */
    public function recordRestock(int $quantity, ?string $notes = null): InventoryLedger
    {
        $this->increment('current_stock', $quantity);
        $this->refresh();

        return $this->inventoryLedgers()->create([
            'shop_id' => $this->shop_id,
            'type' => 'restock',
            'quantity' => $quantity,
            'stock_after' => $this->current_stock,
            'notes' => $notes,
        ]);
    }

    /**
     * Find or create a product by name for a shop.
     */
    public static function findOrCreateForShop(Shop $shop, string $name, string $unit = 'units'): Product
    {
        return $shop->products()->firstOrCreate(
            ['name' => ucwords(strtolower(trim($name)))],
            ['unit' => $unit, 'current_stock' => 0]
        );
    }
}
