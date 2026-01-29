<?php

namespace App\Jobs;

use App\Services\MessageOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessInboundSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $phoneNumber,
        public string $message,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(MessageOrchestrator $orchestrator): void
    {
        Log::info('Processing inbound SMS', [
            'from' => $this->phoneNumber,
            'message' => $this->message,
        ]);

        try {
            $orchestrator->processAndRespond($this->phoneNumber, $this->message);

            Log::info('SMS processed successfully', [
                'from' => $this->phoneNumber,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process SMS', [
                'from' => $this->phoneNumber,
                'message' => $this->message,
                'error' => $e->getMessage(),
            ]);

            throw $e; // Re-throw to trigger retry
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SMS processing job failed permanently', [
            'from' => $this->phoneNumber,
            'message' => $this->message,
            'error' => $exception->getMessage(),
        ]);

        // You could notify admin or send error SMS here
    }
}
