<?php

namespace App\Helpers;

use App\Helpers\DecryptHelper;
use App\Models\EmailAccount;
use App\Models\EmailAccountConfig;
use App\Models\Log;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Exceptions\ConnectionFailedException;

class EmailHelper
{
    public static function emailSender($data, $view = 'emails.invoice-payment')
    {
        try {
            Log::create([
                'log_name' => 'payment_journey_log',
                'description' => ' sending email to client of invoice  ',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $data['id'],
                'properties' => json_encode($data),
            ]);
            Mail::send($view, compact('data'), function ($message) use ($data) {
                $rootDomain = isset($data['brand']->url) ? $data['brand']->url : null;
                
                // If mailgun secret or domain is missing/invalid, fallback to default SMTP driver
                if (empty(env('MAILGUN_SECRET')) || empty(env('MAILGUN_DOMAIN')) || env('MAIL_MAILER') !== 'mailgun') {
                    Config::set('mail.default', 'smtp');
                }
                Config::set('mail.mailers.smtp.host', env('MAIL_HOST'));
                Config::set('mail.mailers.smtp.username', DecryptHelper::decryptdata(env('MAIL_USERNAME')));
                Config::set('mail.mailers.smtp.password', DecryptHelper::decryptdata(env('MAIL_PASSWORD')));
                Config::set('mail.mailers.smtp.port', env('MAIL_PORT'));
                Config::set('mail.mailers.smtp.encryption', env('MAIL_ENCRYPTION'));
                $fromAddress = DecryptHelper::decryptdata(env('MAIL_FROM_ADDRESS'));
                $emailTo = [
                    $data['email'],
                    $fromAddress
                ];
                $message->to($emailTo)->subject('Paid Invoice');
                $message->cc("support@" . $rootDomain);
                $message->from($fromAddress, 'Paid Invoice');
            });
        } catch (Exception $e) {
            Log::create([
                'log_name' => 'payment_journey_log',
                'description' => 'failed sending email to client of invoice due to :   ' . $e->getMessage(),
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $data['id'],
                'properties' => json_encode($data),
            ]);
        }
    }
}
