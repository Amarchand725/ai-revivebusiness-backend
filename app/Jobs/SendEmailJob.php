<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;
    public int $timeout = 45;
    public array $backoff = [10, 30, 60];

    public function __construct(
        protected string $to,
        protected string $subject,
        protected string|Mailable $view,
        public $data = null,
    ) {
        $this->afterCommit();
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        if (is_string($this->view)) {
            Mail::send($this->view, ['data' => $this->data], function ($message): void {
                $message->to($this->to)->subject($this->subject);
            });
        } else {
            Mail::to($this->to)->send($this->view);
        }

        Log::info('Queued email handed to the mail transport.', [
            'subject' => $this->subject,
            'recipient_hash' => hash('sha256', strtolower(trim($this->to))),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Generic email job failed permanently.', [
            'subject' => $this->subject,
            'recipient_hash' => hash('sha256', strtolower(trim($this->to))),
            'exception' => $exception ? $exception::class : null,
        ]);
    }
}
