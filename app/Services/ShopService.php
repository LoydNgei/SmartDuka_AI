<?php

namespace App\Services;

use App\Models\Shop;

class ShopService
{
    /**
     * Register a new shop with the given phone number and name.
     */
    public function registerShop(string $phoneNumber, string $shopName): Shop
    {
        return Shop::firstOrCreate(
            ['phone_number' => $this->normalizePhoneNumber($phoneNumber)],
            ['name' => trim($shopName), 'status' => 'active']
        );
    }

    /**
     * Find a shop by phone number.
     */
    public function findByPhone(string $phoneNumber): ?Shop
    {
        return Shop::findByPhone($this->normalizePhoneNumber($phoneNumber));
    }

    /**
     * Check if a phone number is registered.
     */
    public function isRegistered(string $phoneNumber): bool
    {
        return $this->findByPhone($phoneNumber) !== null;
    }

    /**
     * Activate a suspended shop.
     */
    public function activateShop(Shop $shop): Shop
    {
        $shop->update(['status' => 'active']);
        return $shop->fresh();
    }

    /**
     * Suspend a shop.
     */
    public function suspendShop(Shop $shop): Shop
    {
        $shop->update(['status' => 'suspended']);
        return $shop->fresh();
    }

    /**
     * Normalize phone number to E.164 format.
     * Handles Kenyan numbers like 0712345678 or +254712345678
     */
    private function normalizePhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // If starts with 0, assume Kenya and convert to +254
        if (str_starts_with($phone, '0')) {
            $phone = '+254' . substr($phone, 1);
        }

        // If starts with 254 without +, add +
        if (str_starts_with($phone, '254') && !str_starts_with($phone, '+')) {
            $phone = '+' . $phone;
        }

        return $phone;
    }
}
