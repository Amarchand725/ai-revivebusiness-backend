<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Helpers\ApiRes;
use App\Helpers\PaymentHelper;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class PaymentPageController extends Controller
{
    public function index(Request $request)
    {
        $invoice = Invoice::with("account.paymentGateway", 'currency')->where('token', $request->token)->first();

        $thirtyDaysAgo = Carbon::now()->subDays(30);

        if ($invoice->created_at->lessThanOrEqualTo($thirtyDaysAgo)) {

            Activity::create([
                'log_name' => 'invoice_expired',
                'description' => 'Invoice expired. Created at: ' . $invoice->created_at->format('Y-m-d H:i:s A') .
                    ', Expiry threshold: ' . $thirtyDaysAgo->format('Y-m-d H:i:s A'),
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => null,
            ]);

            return ApiRes::success(
                "The invoice has expired as it was generated more than 30 days ago.",
                200,
                [
                    "html" => "The invoice has expired as it was generated more than 30 days ago."
                ]
            );
        }

        $paymentAccount = $invoice->account;


        if (!$paymentAccount->exists()) {
            return ApiRes::success("Hello there", 200, ["html" => "Account not found please contact support"]);
        }
        $viewName = $paymentAccount->paymentGateway->name;

        if ($viewName) {
            try {
                $html = view("payment-page." . explode(".", $viewName)[0], ['invoice' => $invoice, 'request' => $request])->render();
            } catch (\Exception $e) {
                $html = $e->getMessage()." on line: ".$e->getLine();
            }
        } else {
            $html = "Something went wrong with payment method";
        }
        
        if (!PaymentHelper::validatePaymentAccount($paymentAccount->id, $invoice->id, $invoice->amount)) {
            $html = "Your invoice has been expired due to Merchant error on our side please contact support to resolve this issue!";
        }

        return ApiRes::success("Hello there", 200, ["html" => $html]);
    }
}
