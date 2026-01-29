<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIParserService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('openai.api_key');
        $this->model = config('openai.model', 'gpt-4o-mini');
        $this->baseUrl = config('openai.base_url', 'https://api.openai.com/v1');
    }

    /**
     * Parse a natural language message and extract intent + entities.
     *
     * @param string $message The raw SMS/WhatsApp message
     * @param array $context Optional context (e.g., shop's existing products)
     * @return array{intent: string, entities: array, confidence: float}
     */
    public function parse(string $message, array $context = []): array
    {
        // Rule-based parsing for common patterns (faster, no API cost)
        $ruleBasedResult = $this->parseWithRules($message);
        if ($ruleBasedResult['confidence'] >= 0.8) {
            return $ruleBasedResult;
        }

        // Fall back to LLM for complex messages
        if (!$this->apiKey) {
            Log::warning('OpenAI API key not configured, falling back to rule-based parsing');
            return $ruleBasedResult;
        }

        return $this->parseWithLLM($message, $context);
    }

    /**
     * Rule-based parsing for common message patterns.
     * Fast and free - handles 80% of messages.
     */
    private function parseWithRules(string $message): array
    {
        $originalMessage = trim($message);
        $message = strtolower($originalMessage);

        // Registration patterns
        if (preg_match('/^(start|register|join)\s*(smartduka)?\s*(.*)$/i', $originalMessage, $matches)) {
            $shopName = trim($matches[3] ?: 'My Shop');
            return [
                'intent' => 'register_shop',
                'entities' => ['shop_name' => $shopName],
                'confidence' => 0.95,
            ];
        }

        // Sale patterns: "sold 3 packets of milk", "3 bread sold", "sold milk 5"
        if (preg_match('/sold\s+(\d+)\s+(?:packets?\s+(?:of\s+)?|pieces?\s+(?:of\s+)?|units?\s+(?:of\s+)?)?(.+)/i', $message, $matches)) {
            return [
                'intent' => 'record_sale',
                'entities' => [
                    'quantity' => (int) $matches[1],
                    'product' => $this->normalizeProductName($matches[2]),
                ],
                'confidence' => 0.95,
            ];
        }

        // Alternative sale pattern: "5 milk sold"
        if (preg_match('/^(\d+)\s+(.+?)\s+sold$/i', $message, $matches)) {
            return [
                'intent' => 'record_sale',
                'entities' => [
                    'quantity' => (int) $matches[1],
                    'product' => $this->normalizeProductName($matches[2]),
                ],
                'confidence' => 0.9,
            ];
        }

        // Restock patterns: "add 50 loaves of bread", "restock 20 milk"
        if (preg_match('/(add|restock|received?|got)\s+(\d+)\s+(?:packets?\s+(?:of\s+)?|pieces?\s+(?:of\s+)?|units?\s+(?:of\s+)?|loaves?\s+(?:of\s+)?)?(.+)/i', $message, $matches)) {
            return [
                'intent' => 'restock',
                'entities' => [
                    'quantity' => (int) $matches[2],
                    'product' => $this->normalizeProductName($matches[3]),
                ],
                'confidence' => 0.9,
            ];
        }

        // Stock check patterns
        if (preg_match('/(stock|inventory|what\s+do\s+i\s+have|how\s+much)/i', $message)) {
            // Check if asking about specific product
            if (preg_match('/stock\s+(?:of\s+|for\s+)?(.+)/i', $message, $matches)) {
                return [
                    'intent' => 'check_stock',
                    'entities' => ['product' => $this->normalizeProductName($matches[1])],
                    'confidence' => 0.85,
                ];
            }
            return [
                'intent' => 'check_stock',
                'entities' => [],
                'confidence' => 0.9,
            ];
        }

        // Insight patterns
        if (preg_match('/(best\s*seller|top\s*sell|what\s+sold|sales?\s+summary|insights?|report|today|yesterday)/i', $message)) {
            return [
                'intent' => 'get_insights',
                'entities' => [],
                'confidence' => 0.85,
            ];
        }

        // Help patterns
        if (preg_match('/^(help|commands?|how\s+to|menu|\?)$/i', $message)) {
            return [
                'intent' => 'help',
                'entities' => [],
                'confidence' => 1.0,
            ];
        }

        // Unknown intent
        return [
            'intent' => 'unknown',
            'entities' => [],
            'confidence' => 0.0,
        ];
    }

    /**
     * LLM-based parsing for complex messages.
     */
    private function parseWithLLM(string $message, array $context = []): array
    {
        $systemPrompt = $this->buildSystemPrompt($context);

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(config('openai.timeout', 30))
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $message],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature' => 0.1,
                    'max_tokens' => 200,
                ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                $parsed = json_decode($content, true);

                if ($parsed && isset($parsed['intent'])) {
                    return [
                        'intent' => $parsed['intent'],
                        'entities' => $parsed['entities'] ?? [],
                        'confidence' => $parsed['confidence'] ?? 0.8,
                    ];
                }
            }

            Log::error('OpenAI API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

        } catch (\Exception $e) {
            Log::error('OpenAI API exception', ['error' => $e->getMessage()]);
        }

        // Fallback to rule-based if LLM fails
        return $this->parseWithRules($message);
    }

    /**
     * Build the system prompt for the LLM.
     */
    private function buildSystemPrompt(array $context = []): string
    {
        $productList = '';
        if (!empty($context['products'])) {
            $productList = "\n\nExisting products in this shop: " . implode(', ', $context['products']);
        }

        return <<<PROMPT
You are an AI assistant for SmartDuka, a retail inventory system for small African shops.
Your job is to parse SMS messages and extract the intent and entities.

Available intents:
- register_shop: User wants to register a new shop. Extract: shop_name
- record_sale: User sold items. Extract: product, quantity
- restock: User received/added new stock. Extract: product, quantity
- check_stock: User wants to check inventory. Extract: product (optional)
- get_insights: User wants sales insights/analytics
- help: User needs help using the system
- unknown: Cannot determine intent

Respond with JSON only:
{
  "intent": "intent_name",
  "entities": { "product": "name", "quantity": 5 },
  "confidence": 0.9
}

Rules:
- Normalize product names (e.g., "loaves of bread" → "bread")
- Handle Swahili/Sheng mixed with English
- Be lenient with spelling errors
- Quantity must be a positive integer{$productList}
PROMPT;
    }

    /**
     * Normalize product names for consistency.
     */
    private function normalizeProductName(string $name): string
    {
        $name = trim($name);

        // Remove common prefixes/suffixes
        $name = preg_replace('/\s*(packets?|pieces?|loaves?|bottles?|bags?|units?|of)\s*/i', ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);
        $name = trim($name);

        // Capitalize properly
        return ucwords(strtolower($name));
    }
}
