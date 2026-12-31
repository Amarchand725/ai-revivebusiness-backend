<?php

namespace App\Traits;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

trait NotifiesUsers
{
    /**
     * Notify multiple users. Numeric identifiers are resolved to users so an
     * invoice/task id can never accidentally become the notification recipient.
     */
    public function notifyUsers($users, $title, $message, $url = null, $type = 'info', $extra = [])
    {
        $users = collect(is_array($users) ? $users : [$users])
            ->flatten()
            ->filter(fn ($user) => $user instanceof User || is_numeric($user))
            ->map(fn ($user) => $user instanceof User ? $user : User::find($user))
            ->filter()
            ->unique(fn (User $user) => $user->getKey())
            ->values();

        if ($users->isEmpty()) {
            Log::warning('Notification skipped because no valid user recipient exists.', [
                'source_type' => $this::class,
                'source_id' => $this->getKey(),
                'notification_type' => $type,
            ]);

            return;
        }

        $deduplicationKey = $extra['_deduplication_key'] ?? null;
        unset($extra['_deduplication_key']);
        $cacheKey = $deduplicationKey
            ? 'notification-dispatch:'.hash('sha256', $deduplicationKey)
            : null;

        if ($cacheKey && ! Cache::add($cacheKey, now()->toIso8601String(), now()->addDays(30))) {
            Log::info('Duplicate notification dispatch skipped.', [
                'source_type' => $this::class,
                'source_id' => $this->getKey(),
                'notification_type' => $type,
            ]);

            return;
        }

        try {
            Notification::send($users, new SystemNotification($title, $message, $url, $type, $extra));
        } catch (Throwable $exception) {
            if ($cacheKey) {
                Cache::forget($cacheKey);
            }

            Log::error('Notification could not be queued.', [
                'source_type' => $this::class,
                'source_id' => $this->getKey(),
                'notification_type' => $type,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }

    public function notifyUser($user, $title, $message, $url = null, $type = 'info', $extra = [])
    {
        $this->notifyUsers([$user], $title, $message, $url, $type, $extra);
    }
}
