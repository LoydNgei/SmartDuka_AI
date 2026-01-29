<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmsWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_unregistered_user_gets_registration_prompt(): void
    {
        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'Hello',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Welcome to SmartDuka');
        $response->assertSee('START SMARTDUKA');
    }

    public function test_can_register_new_shop(): void
    {
        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'START SMARTDUKA Mama Jane Kiosk',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Welcome to SmartDuka');
        $response->assertSee('Mama Jane Kiosk');

        $this->assertDatabaseHas('shops', [
            'name' => 'Mama Jane Kiosk',
            'phone_number' => '+254712345678',
        ]);
    }

    public function test_existing_user_gets_welcome_back(): void
    {
        Shop::create([
            'name' => 'Test Shop',
            'phone_number' => '+254712345678',
        ]);

        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'START SMARTDUKA Another Shop',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Welcome back');
    }

    public function test_can_record_sale(): void
    {
        $shop = Shop::create([
            'name' => 'Test Shop',
            'phone_number' => '+254712345678',
        ]);

        Product::create([
            'shop_id' => $shop->id,
            'name' => 'Bread',
            'current_stock' => 50,
        ]);

        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'Sold 3 bread',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Sale recorded');
        $response->assertSee('47'); // 50 - 3

        $this->assertDatabaseHas('products', [
            'shop_id' => $shop->id,
            'name' => 'Bread',
            'current_stock' => 47,
        ]);
    }

    public function test_can_restock(): void
    {
        $shop = Shop::create([
            'name' => 'Test Shop',
            'phone_number' => '+254712345678',
        ]);

        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'Add 50 milk',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Restock recorded');
        $response->assertSee('50');

        $this->assertDatabaseHas('products', [
            'shop_id' => $shop->id,
            'name' => 'Milk',
            'current_stock' => 50,
        ]);
    }

    public function test_can_check_stock(): void
    {
        $shop = Shop::create([
            'name' => 'Test Shop',
            'phone_number' => '+254712345678',
        ]);

        Product::create([
            'shop_id' => $shop->id,
            'name' => 'Bread',
            'current_stock' => 25,
        ]);

        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'Stock',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Stock Summary');
        $response->assertSee('Bread');
        $response->assertSee('25');
    }

    public function test_help_command_works(): void
    {
        Shop::create([
            'name' => 'Test Shop',
            'phone_number' => '+254712345678',
        ]);

        $response = $this->post('/api/sms/callback/sync', [
            'from' => '+254712345678',
            'text' => 'help',
        ]);

        $response->assertStatus(200);
        $response->assertSee('SmartDuka Commands');
    }

    public function test_webhook_validates_required_fields(): void
    {
        $response = $this->postJson('/api/sms/callback/sync', [
            'from' => '+254712345678',
            // missing 'text' field
        ]);

        $response->assertStatus(422); // Validation error
    }

    public function test_async_webhook_returns_empty_200(): void
    {
        $response = $this->post('/api/sms/callback', [
            'from' => '+254712345678',
            'text' => 'Hello',
        ]);

        $response->assertStatus(200);
        $response->assertSee('', false); // Empty body expected
    }

    public function test_health_endpoint_works(): void
    {
        $response = $this->get('/api/health');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'ok',
            'service' => 'SmartDuka AI',
        ]);
    }
}
