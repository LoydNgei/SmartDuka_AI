<?php

namespace App\Services;

use App\Models\Shop;
use Illuminate\Support\Facades\Log;

class MessageOrchestrator
{
    public function __construct(
        private AIParserService $aiParser,
        private ShopService $shopService,
        private InventoryService $inventoryService,
        private SalesInsightService $insightService,
        private SmsService $smsService,
    ) {}

    /**
     * Process an incoming SMS and return a response.
     */
    public function handleMessage(string $phoneNumber, string $message): string
    {
        Log::info('Processing SMS', ['from' => $phoneNumber, 'message' => $message]);

        // Find the shop by phone number
        $shop = $this->shopService->findByPhone($phoneNumber);

        // Build context for AI parser
        $context = [];
        if ($shop) {
            $context['products'] = $shop->products->pluck('name')->toArray();
        }

        // Parse the message with AI
        $parsed = $this->aiParser->parse($message, $context);

        Log::info('Parsed intent', $parsed);

        // Route to appropriate handler
        return $this->routeIntent($parsed, $phoneNumber, $shop);
    }

    /**
     * Route the parsed intent to the appropriate handler.
     */
    private function routeIntent(array $parsed, string $phoneNumber, ?Shop $shop): string
    {
        $intent = $parsed['intent'];
        $entities = $parsed['entities'];

        // Handle registration (doesn't require existing shop)
        if ($intent === 'register_shop') {
            return $this->handleRegisterShop($phoneNumber, $entities['shop_name'] ?? 'My Shop');
        }

        // Handle help (doesn't require existing shop)
        if ($intent === 'help') {
            return $this->handleHelp($shop !== null);
        }

        // All other intents require a registered shop
        if (!$shop) {
            return $this->handleUnregistered();
        }

        // Check if shop is active
        if (!$shop->isActive()) {
            return "Your shop has been suspended. Please contact support.";
        }

        return match ($intent) {
            'record_sale' => $this->handleRecordSale($shop, $entities),
            'restock' => $this->handleRestock($shop, $entities),
            'check_stock' => $this->handleCheckStock($shop, $entities),
            'get_insights' => $this->handleGetInsights($shop),
            default => $this->handleUnknown($parsed),
        };
    }

    /**
     * Handle shop registration.
     */
    private function handleRegisterShop(string $phoneNumber, string $shopName): string
    {
        $existingShop = $this->shopService->findByPhone($phoneNumber);

        if ($existingShop) {
            return "Welcome back, {$existingShop->name}! 👋\n\nYour shop is already registered. Text 'help' for commands.";
        }

        $shop = $this->shopService->registerShop($phoneNumber, $shopName);

        return <<<MSG
🎉 Welcome to SmartDuka, {$shop->name}!

Your shop is now registered. Here's how to use SmartDuka:

📦 Add stock: "Add 50 bread"
💰 Record sale: "Sold 3 bread"
📊 Check stock: "Stock"
📈 Sales report: "What sold today?"

Start by adding your products!
MSG;
    }

    /**
     * Handle sale recording.
     */
    private function handleRecordSale(Shop $shop, array $entities): string
    {
        if (empty($entities['product']) || empty($entities['quantity'])) {
            return "I couldn't understand the sale. Please use format: 'Sold 3 bread'";
        }

        $result = $this->inventoryService->recordSale(
            $shop,
            $entities['product'],
            $entities['quantity']
        );

        $response = $result['message'];

        if (isset($result['warning'])) {
            $response .= "\n\n" . $result['warning'];
        }

        return $response;
    }

    /**
     * Handle restocking.
     */
    private function handleRestock(Shop $shop, array $entities): string
    {
        if (empty($entities['product']) || empty($entities['quantity'])) {
            return "I couldn't understand. Please use format: 'Add 50 bread'";
        }

        $result = $this->inventoryService->recordRestock(
            $shop,
            $entities['product'],
            $entities['quantity']
        );

        return $result['message'];
    }

    /**
     * Handle stock checking.
     */
    private function handleCheckStock(Shop $shop, array $entities): string
    {
        $productName = $entities['product'] ?? null;
        return $this->inventoryService->getStockSummary($shop, $productName);
    }

    /**
     * Handle insights/analytics request.
     */
    private function handleGetInsights(Shop $shop): string
    {
        $summary = $this->insightService->getTodaySummary($shop);
        $prediction = $this->insightService->getPrediction($shop);

        return "{$summary}\n\n{$prediction}";
    }

    /**
     * Handle unregistered user.
     */
    private function handleUnregistered(): string
    {
        return <<<MSG
👋 Welcome to SmartDuka!

You're not registered yet. To start, text:
START SMARTDUKA [Your Shop Name]

Example:
START SMARTDUKA Mama Jane Kiosk
MSG;
    }

    /**
     * Handle help request.
     */
    private function handleHelp(bool $isRegistered): string
    {
        if (!$isRegistered) {
            return $this->handleUnregistered();
        }

        return <<<MSG
📱 SmartDuka Commands:

📦 Add stock:
"Add 50 bread"
"Restock 20 milk"

💰 Record sale:
"Sold 3 bread"
"5 sodas sold"

📊 Check stock:
"Stock"
"Stock of milk"

📈 Sales insights:
"What sold today?"
"Best sellers"

Need help? Reply HELP anytime!
MSG;
    }

    /**
     * Handle unknown intent.
     */
    private function handleUnknown(array $parsed): string
    {
        if ($parsed['confidence'] < 0.5) {
            return "I didn't understand that message. Text 'help' for available commands.";
        }

        return "I'm not sure what you mean. Try:\n- 'Sold 3 bread'\n- 'Add 20 milk'\n- 'Stock'\n- 'What sold today?'";
    }

    /**
     * Process and respond to SMS (full flow including sending response).
     */
    public function processAndRespond(string $phoneNumber, string $message): void
    {
        $response = $this->handleMessage($phoneNumber, $message);

        // Send the response back via SMS
        $this->smsService->send($phoneNumber, $response);
    }
}
