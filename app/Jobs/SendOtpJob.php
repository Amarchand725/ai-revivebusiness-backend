<?php

namespace App\Jobs;

use App\Mail\OtpMail;
use App\Models\OtpToken;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class SendOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public int $timeout = 30;

    public array $backoff = [10, 30, 60];
    protected $otp;
    /**
     * Create a new job instance.
     */
    public function __construct(OtpToken $otp)
    {
        $this->otp = $otp;
        $this->afterCommit();
        $this->onQueue('emails');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Mail::to($this->otp->model->email)->send(new OtpMail($this->otp));
    }
}
