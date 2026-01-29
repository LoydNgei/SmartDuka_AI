<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessInboundSms;
use App\Services\MessageOrchestrator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class SmsWebhookController extends Controller
{
    public function __construct(
        private MessageOrchestrator $orchestrator,
    ) {}

    /**
     * Handle incoming SMS callback from Africa's Talking.
     *
     * Africa's Talking sends POST requests with form data:
     * - from: The sender's phone number
     * - to: The shortcode/number the message was sent to
     * - text: The message content
     * - date: When the message was received
     * - id: Unique message ID from AT
     * - linkId: (optional) Used for premium SMS
     */
    public function handle(Request $request): Response
    {
        Log::info('Incoming SMS webhook', $request->all());

        // Validate required fields
        $validated = $request->validate([
            'from' => 'required|string',
            'text' => 'required|string',
            'to' => 'nullable|string',
            'date' => 'nullable|string',
            'id' => 'nullable|string',
        ]);

        $from = $validated['from'];
        $text = trim($validated['text']);

        // Dispatch to queue for async processing (better UX, prevents timeouts)
        ProcessInboundSms::dispatch($from, $text);

        // Africa's Talking expects a 200 response with no body for success
        return response('', 200);
    }

    /**
     * Handle SMS synchronously (for testing/simple deployment).
     * Returns the response message in the body.
     */
    public function handleSync(Request $request): Response
    {
        $validated = $request->validate([
            'from' => 'required|string',
            'text' => 'required|string',
        ]);

        $from = $validated['from'];
        $text = trim($validated['text']);

        try {
            $response = $this->orchestrator->handleMessage($from, $text);

            return response($response, 200)
                ->header('Content-Type', 'text/plain');

        } catch (\Exception $e) {
            Log::error('SMS processing error', [
                'from' => $from,
                'text' => $text,
                'error' => $e->getMessage(),
            ]);

            return response('Sorry, something went wrong. Please try again.', 200)
                ->header('Content-Type', 'text/plain');
        }
    }

    /**
     * Delivery report callback (optional).
     */
    public function deliveryReport(Request $request): Response
    {
        Log::info('SMS Delivery Report', $request->all());

        // You could store delivery status in database here
        // Fields: id, status, failureReason, phoneNumber, networkCode

        return response('', 200);
    }
}
