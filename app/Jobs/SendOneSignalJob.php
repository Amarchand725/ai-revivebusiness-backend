<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendOneSignalJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public array $backoff = [10, 30];

    public function __construct(
        protected string $userId,
        protected string $title,
        protected string $message,
        protected ?string $url = null,
        protected ?string $deduplicationKey = null,
    ) {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $cacheKey = $this->deduplicationKey
            ? 'onesignal-sent:'.hash('sha256', $this->deduplicationKey)
            : null;

        if ($cacheKey && ! Cache::add($cacheKey, now()->toIso8601String(), now()->addDays(30))) {
            Log::info('Duplicate OneSignal notification skipped.', ['user_id' => $this->userId]);

            return;
        }

        try {
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Basic '.config('services.onesignal.rest_api_key'),
            ])->post('https://onesignal.com/api/v1/notifications', [
                'app_id' => config('services.onesignal.app_id'),
                'include_external_user_ids' => [$this->userId],
                'headings' => ['en' => $this->title],
                'contents' => ['en' => $this->message],
                'url' => $this->url,
            ])->throw();

            Log::info('OneSignal notification accepted by the provider.', ['user_id' => $this->userId]);
        } catch (Throwable $exception) {
            if ($cacheKey) {
                Cache::forget($cacheKey);
            }

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('OneSignal notification job failed permanently.', [
            'user_id' => $this->userId,
            'exception' => $exception ? $exception::class : null,
        ]);
    }
}
