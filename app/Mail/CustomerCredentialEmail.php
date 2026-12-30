<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerCredentialEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;

    public function __construct($user)
    {
        $this->user = $user;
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
