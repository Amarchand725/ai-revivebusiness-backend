<?php

namespace App\Jobs;

use App\Helpers\PaymentHelper;
use App\Models\Log;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateCcTypeOfPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $payment;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Payment $payment)
    {
        //
        $this->payment = $payment;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        //

        $payment = $this->payment;
        Log::create([
            'log_name' => 'payment_journey_log',
            'description' => 'here we are in handle of cc type of payment',
            'causer_type' => 'App\Models\Payment',
            'causer_id' => $payment->id,
            'properties' => json_encode($payment),
        ]);
        $transactionId = $payment->transaction_id;
        $payment->load("paymentAccount.paymentGateway");
        $method = $payment->paymentAccount && $payment->paymentAccount->paymentGateway? $payment->paymentAccount->paymentGateway->name: null;
        if($method == 'authorize.net'){
            PaymentHelper::updateAuthorizeTransactionCC($payment);
        }elseif($method == 'nmi'){
            PaymentHelper::updatePaymentCardType($transactionId);
        }
    }
}
