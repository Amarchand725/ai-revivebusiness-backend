<?php

namespace App\Helpers;

use App\Jobs\SendInvoicePaidEmailJob;

class EmailHelper
{
    public static function emailSender($data, $view = 'emails.invoice-payment')
    {
        SendInvoicePaidEmailJob::dispatch($data)->afterCommit();
    }
}
