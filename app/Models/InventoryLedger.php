<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class InventoryLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'shop_id',
        'type',
        'quantity',
        'stock_after',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'stock_after' => 'integer',
    ];

    /**
     * Get the product for this ledger entry.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the shop for this ledger entry.
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Scope: Only sales.
     */
    public function scopeSales(Builder $query): Builder
    {
        return $query->where('type', 'sale');
    }

    /**
     * Scope: Only restocks.
     */
    public function scopeRestocks(Builder $query): Builder
    {
        return $query->where('type', 'restock');
    }

    /**
     * Scope: Entries from today.
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * Scope: Entries from a specific date range.
     */
    public function scopeDateRange(Builder $query, $startDate, $endDate): Builder
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}
