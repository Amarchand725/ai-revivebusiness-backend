<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Models\Log as ActivityLog;
use App\Services\InvoicePdfService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendInvoicePaidEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    public array $backoff = [10, 30, 60];

    public function __construct(public array $data)
    {
        $this->afterCommit();
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        $invoiceId = (int) ($this->data['id'] ?? 0);
        $recipient = trim((string) ($this->data['email'] ?? ''));

        if ($invoiceId < 1 || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            Log::error('Paid invoice email has invalid dispatch data.', ['invoice_id' => $invoiceId]);

            return;
        }

        $sentKey = 'invoice-paid-email-sent:'.$invoiceId;
        $lockKey = 'invoice-paid-email-lock:'.$invoiceId;

        Cache::lock($lockKey, 60)->block(5, function () use ($invoiceId, $recipient, $sentKey): void {
            if (Cache::has($sentKey)) {
                Log::info('Duplicate paid invoice email skipped.', ['invoice_id' => $invoiceId]);

                return;
            }

            $invoice = Invoice::find($invoiceId);
            if (! $invoice) {
                Log::error('Paid invoice email skipped because the invoice does not exist.', ['invoice_id' => $invoiceId]);

                return;
            }

            $invoice->loadMissing(['brand', 'account', 'currency', 'order.lead']);
            $lead = $invoice->order?->lead;
            $this->data = array_merge([
                'name' => $lead?->name,
                'phonenumber' => $lead?->phone,
                'address' => $lead?->address,
                'description' => $invoice->note,
                'amount' => $invoice->amount,
                'brand' => $invoice->brand,
                'currency' => $invoice->currency?->symbol ?? '$',
                'payment_account' => $invoice->account,
            ], $this->data);

            $pdf = app(InvoicePdfService::class)->make($invoice)->output();
            if ($pdf === '') {
                throw new \RuntimeException('Generated paid invoice PDF is empty.');
            }

            $this->send($recipient, $pdf, (float) $invoice->paid_amount);
            Cache::forever($sentKey, now()->toIso8601String());

            ActivityLog::create([
                'log_name' => 'payment_journey_log',
                'description' => 'Paid invoice email with PDF attachment handed to the mail transport.',
                'causer_type' => Invoice::class,
                'causer_id' => $invoiceId,
                'properties' => json_encode(['invoice_id' => $invoiceId]),
            ]);

            Log::info('Paid invoice email with PDF attachment sent to the mail transport.', ['invoice_id' => $invoiceId]);
        });
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Paid invoice email job failed permanently.', [
            'invoice_id' => (int) ($this->data['id'] ?? 0),
            'exception' => $exception ? $exception::class : null,
        ]);
    }

    private function send(string $recipient, string $pdf, float $paidAmount): void
    {
        $data = $this->data;
        $rootDomain = $data['brand']->url ?? null;
        $fromAddress = \App\Helpers\DecryptHelper::decryptdata(config('mail.from.address'));

        if (config('mail.default') !== 'mailgun' || empty(config('services.mailgun.secret')) || empty(config('services.mailgun.domain'))) {
            Config::set('mail.default', 'smtp');
        }

        Config::set('mail.mailers.smtp.host', config('mail.mailers.smtp.host'));
        Config::set('mail.mailers.smtp.username', \App\Helpers\DecryptHelper::decryptdata(config('mail.mailers.smtp.username')));
        Config::set('mail.mailers.smtp.password', \App\Helpers\DecryptHelper::decryptdata(config('mail.mailers.smtp.password')));

        $filename = 'invoice-'.$this->data['id'].'.pdf';
        Mail::send('emails.invoice-payment', compact('data', 'paidAmount'), function ($message) use ($recipient, $rootDomain, $fromAddress, $pdf, $filename): void {
            $recipients = array_filter([$recipient, $fromAddress], fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false);
            $message->to($recipients)->subject('Paid Invoice');
            $message->attachData($pdf, $filename, ['mime' => 'application/pdf']);

            if ($rootDomain) {
                $message->cc('support@'.$rootDomain);
            }

            if ($fromAddress) {
                $message->from($fromAddress, 'Paid Invoice');
            }
        });
    }
}
