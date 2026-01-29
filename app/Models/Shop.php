<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone_number',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /**
     * Get all products for this shop.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Get all inventory ledger entries for this shop.
     */
    public function inventoryLedgers(): HasMany
    {
        return $this->hasMany(InventoryLedger::class);
    }

    /**
     * Check if shop is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get products that are low on stock.
     */
    public function lowStockProducts()
    {
        return $this->products()
            ->whereRaw('current_stock <= low_stock_threshold')
            ->get();
    }

    /**
     * Find a shop by phone number.
     */
    public static function findByPhone(string $phoneNumber): ?Shop
    {
        return static::where('phone_number', $phoneNumber)->first();
    }
}
