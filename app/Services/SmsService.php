<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    private string $username;
    private string $apiKey;
    private string $baseUrl;
    private ?string $shortcode;
    private ?string $senderId;

    public function __construct()
    {
        $this->username = config('africastalking.username');
        $this->apiKey = config('africastalking.api_key');
        $this->shortcode = config('africastalking.shortcode');
        $this->senderId = config('africastalking.sender_id');

        $env = config('africastalking.environment', 'sandbox');
        $this->baseUrl = config("africastalking.base_url.{$env}");
    }

    /**
     * Send an SMS message to a phone number.
     */
    public function send(string $to, string $message): array
    {
        // Ensure phone number is in correct format
        $to = $this->normalizePhoneNumber($to);

        $payload = [
            'username' => $this->username,
            'to' => $to,
            'message' => $message,
        ];

        // Add sender ID if configured (only for production)
        if ($this->senderId && config('africastalking.environment') === 'production') {
            $payload['from'] = $this->senderId;
        }

        try {
            $response = Http::withHeaders([
                'apiKey' => $this->apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json',
            ])->asForm()->post("{$this->baseUrl}/messaging", $payload);

            $result = $response->json();

            Log::info('SMS sent', [
                'to' => $to,
                'message' => substr($message, 0, 50) . '...',
                'response' => $result,
            ]);

            if ($response->successful() && isset($result['SMSMessageData'])) {
                $recipients = $result['SMSMessageData']['Recipients'] ?? [];
                $recipient = $recipients[0] ?? null;

                return [
                    'success' => $recipient && $recipient['status'] === 'Success',
                    'message_id' => $recipient['messageId'] ?? null,
                    'cost' => $recipient['cost'] ?? null,
                    'status' => $recipient['status'] ?? 'Unknown',
                ];
            }

            return [
                'success' => false,
                'error' => $result['SMSMessageData']['Message'] ?? 'Unknown error',
            ];

        } catch (\Exception $e) {
            Log::error('SMS send failed', [
                'to' => $to,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send bulk SMS to multiple recipients.
     */
    public function sendBulk(array $recipients, string $message): array
    {
        $results = [];
        foreach ($recipients as $to) {
            $results[$to] = $this->send($to, $message);
        }
        return $results;
    }

    /**
     * Normalize phone number to E.164 format.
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
