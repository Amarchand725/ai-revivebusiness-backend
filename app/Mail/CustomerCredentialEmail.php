<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerCredentialEmail extends Mailable
{
    use Queueable, SerializesModels;

    public int $tries = 4;

    public int $timeout = 45;

    public array $backoff = [10, 30, 60];

    public $user;

    public function __construct($user)
    {
        $this->user = $user;
        $this->afterCommit();
        $this->onQueue('emails');
    }

    public function build()
    {
        return $this->subject('Your Customer Portal Access')
            ->markdown('emails.user.customer-portal-credentials')
            ->with([
                'user'      => $this->user,
                'portalUrl' => rtrim(config('system.client_login_portal_base_url'), '/') . '/login',
            ]);
    }
}
