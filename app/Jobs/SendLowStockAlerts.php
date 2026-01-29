<?php

namespace App\Jobs;

use App\Models\Shop;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendLowStockAlerts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    /**
     * Execute the job.
     */
    public function handle(SmsService $smsService): void
    {
        Log::info('Running low stock alert check');

        $shops = Shop::where('status', 'active')->get();

        foreach ($shops as $shop) {
            $lowStockProducts = $shop->lowStockProducts();

            if ($lowStockProducts->isEmpty()) {
                continue;
            }

            $message = $this->buildAlertMessage($shop, $lowStockProducts);

            $result = $smsService->send($shop->phone_number, $message);

            Log::info('Low stock alert sent', [
                'shop' => $shop->name,
                'products' => $lowStockProducts->pluck('name')->toArray(),
                'sms_result' => $result,
            ]);
        }
    }

    /**
     * Build the alert message.
     */
    private function buildAlertMessage(Shop $shop, $lowStockProducts): string
    {
        $lines = ["⚠️ Low Stock Alert - {$shop->name}"];

        foreach ($lowStockProducts->take(5) as $product) {
            $lines[] = "- {$product->name}: {$product->current_stock} {$product->unit}";
        }

        if ($lowStockProducts->count() > 5) {
            $lines[] = "...and " . ($lowStockProducts->count() - 5) . " more items";
        }

        $lines[] = "";
        $lines[] = "Reply with 'Stock' for full inventory.";

        return implode("\n", $lines);
    }
}
