<?php

namespace App\Helpers;

use App\Helper\NotificationHelper;
use App\Models\AccountMonthlyReport;
use App\Models\Brand;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Log;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentHistory;
use App\Models\ProjectMilestone;
use App\Models\SalesTeamMember;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use net\authorize\api\constants\ANetEnvironment;
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;

class PaymentHelper
{

    /**
     * @param $accountId
     * @return bool
     */
    public static function accountHasLimit($accountId, $additionalAmount = 0): bool
    {
        if (self::hasDailyLimitReached($accountId, $additionalAmount)) return false;
        // $report = AccountMonthlyReport::where('payment_account_id', $accountId)->where("created_year", Carbon::now()->year)->where('created_month', Carbon::now()->month)->first();
        // if (!$report) {
            $pay = PaymentAccount::find($accountId);
            if ($pay->monthly_limit > ($additionalAmount + 100))
                return true;
            else
                return false;
        // }
        // if ($report->remaining == 0) return false;
        // return !$report->remaining || $report->remaining > 100;
    }

    private static function hasDailyLimitReached($accountId, $additionalAmount)
    {
        // $payments = Payment::where('payment_account_id', $accountId)->whereDate("transaction_time", Carbon::today())->sum('amount');
        
        $payments = Payment::where('payment_account_id', $accountId)->whereDate("created_at", Carbon::today())->sum('amount');
        $payments += (float)$additionalAmount;
        $account = PaymentAccount::find($accountId);
        
        return $payments >= $account->daily_limit;
    }

    /**
     * @param $invoiceId
     * @return bool
     */
    public static function validateBrandAccount($invoiceId): bool
    {
        // $invoice = Invoice::select([
        //     'id',
        //     'lead_id',
        //     'account_id',
        // ])->with([
        //     "lead.brand.paymentAccounts" => function ($q) {
        //         $q->select('payment_accounts.id');
        //     },
        // ])->find($invoiceId);
        // $arrayOfBrandAccounts = $invoice->lead->brand->paymentAccounts->pluck("id")->all();
        
        // return in_array($invoice->account_id, $arrayOfBrandAccounts);

        $invoice = Invoice::select([
            'id',
            'lead_id',
            'account_id',
        ])
        ->with([
            "lead.brand.paymentAccounts" => function ($q) {
                $q->select('id', 'brand_id', 'payment_account_id');
            },
        ])
        ->find($invoiceId);
        
        $arrayOfBrandAccounts = $invoice->lead->brand->paymentAccounts->pluck("payment_account_id")->all();
        
        return in_array($invoice->account_id, $arrayOfBrandAccounts);
    }

    public static function validatePaymentAccount($paymentAccountId, $invoiceId, $additionalAmount = 0)
    {
        if (!self::accountHasLimit($paymentAccountId, $additionalAmount) || !self::validateBrandAccount($invoiceId)) {
            Invoice::where('id',$invoiceId)->update([
                'status' => 'expired',
            ]);
            return false;
        }
        return true;
    }


    public static function getPureDomain($url)
    {
        $fullUrl = $url;
        $parsedUrl = parse_url($fullUrl);
        $host = $parsedUrl['host'];
        return str_replace('www.', '', $host);
    }

    public static function fetchNmiTransaction($transaction_id)
    {
        $payment = Payment::with('paymentAccount')->where('transaction_id', $transaction_id)->first();
        \App\Models\Log::create([
            'log_name' => 'payment_journey_log',
            'description' => 'here we are in handle of cc type of fetchNmiTransaction in payment helper',
            'causer_type' => 'App\Models\Payment',
            'causer_id' => $payment->id,
            'properties' => $transaction_id,
            'auth_id' => null,
        ]);
        if (!$payment) return "No payment found";
        //        dd(env($payment->paymentAccount->data[0]));
        $security_key = DecryptHelper::decryptdata(env($payment->paymentAccount->data[0]));
        $postStr = 'transaction_id=' . $transaction_id . '&security_key=' . $security_key . "&action_type=sale";
        $url = "https://secure.nmi.com/api/query.php?" . $postStr;
        $response = Http::get($url)->body();
        $testXmlSimple = new \SimpleXMLElement($response);
        if (!isset($testXmlSimple->transaction)) {
            return ApiRes::fail('No transactions returned for transaction id: ' . $transaction_id . ' on merchant: ' . $payment->paymentAccount->name, 501, ["No transaction"], true);
        }
        $data = json_decode(json_encode($testXmlSimple->transaction), false);
        return ApiRes::success("Transaction Found", 200, $data, true);
    }

    // \App\Helpers\PaymentHelper::fetchAuthorizeTransaction('44241730043');

    public static function updatePaymentCardType($transactionId)
    {

        \App\Models\Log::create([
            'log_name' => 'payment_journey_log',
            'description' => 'here we are in handle of cc type of updatePaymentCardType',
            'causer_type' => 'App\Models\Payment',
            'causer_id' => null,
            'properties' => $transactionId,
            'auth_id' => null,
        ]);
        $tran = self::fetchNmiTransaction($transactionId);
        if ($tran['status'] == 'fail') {
            \App\Models\Log::create([
                'log_name' => 'payment_journey_log',
                'description' => 'here we are in updatePaymentCardType of payment helper and $tran status is fail',
                'causer_type' => 'App\Models\Payment',
                'causer_id' => null,
                'properties' => json_encode($tran),
                'auth_id' => null,
            ]);
            return $tran["message"];
        } else {
            $ccType = str_replace(' ', '', strtolower($tran["data"]->cc_type));
            $cardNumber = isset($tran["data"]->cc_number)?$tran["data"]->cc_number:"0";

            if( $cardNumber[0]  == 5){
                $ccType = 'mastercard';
            }elseif($cardNumber[0] == 4){
                $ccType = 'visa';
            }

            $paymentUpdate = \DB::table('payments')->where('transaction_id', $transactionId)
                ->update([
                    'cc_type' => $ccType,
                    'charge_object' => serialize($tran["data"])
                ]);
            return $transactionId . " updated successfully and its card type is " . $ccType . ' update status: ' . $paymentUpdate;
        }
    }

    public static function fetchAuthorizeTransaction($transactionId)
    {


        $payment = Payment::with('paymentAccount')->where('transaction_id', $transactionId)->first();
        $paymentAccount = $payment->paymentAccount;

        $loginId = DecryptHelper::decryptdata(env($paymentAccount->data[0]));
        $transId = DecryptHelper::decryptdata(env($paymentAccount->data[1]));


        /* Create a merchantAuthenticationType object with authentication details
               retrieved from the constants file */
        $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
        $merchantAuthentication->setName($loginId);
        $merchantAuthentication->setTransactionKey($transId);;

        $request = new AnetAPI\GetTransactionDetailsRequest();
        $request->setMerchantAuthentication($merchantAuthentication);
        $request->setTransId($transactionId);


        $controller = new AnetController\GetTransactionDetailsController($request);

        $response = $controller->executeWithApiResponse(ANetEnvironment::PRODUCTION);


        if (($response != null) && ($response->getMessages()->getResultCode() == "Ok")) {
            return ApiRes::success("Feteched Successfull!", 200, $response, true);
        } else {
            $errorMessages = $response->getMessages()->getMessage();
            return ApiRes::fail("Something went wrong", 501, ["Response : " . $errorMessages[0]->getCode() . "  " . $errorMessages[0]->getText()], true);
        }
    }


    /**
     * @param Payment $paymentModel
     * @return bool
     */
    public static function updateAuthorizeTransactionCC(Payment $paymentModel)
    {

        $payment = self::fetchAuthorizeTransaction($paymentModel->transaction_id);
        if ($payment['code'] == 200) {
            $paymentData = $payment['data'];
            $transaction = $paymentData->getTransaction();
            if ($transaction->getPayment()->getCreditCard() != null) {
                $ccType = str_replace(" ", '', strtolower($paymentData->getTransaction()->getPayment()->getCreditCard()->getCardType()));
                $paymentModel->cc_type = $ccType;
                $paymentModel->charge_object = serialize($transaction);
                $paymentModel->save();
                return ApiRes::success('Updated Successfully!', 200, ['transaction id: ' . $paymentModel->transaction_id . ' successfully updated!'], true);
            } else {
                return ApiRes::fail('Failed to obtain getCreditCard ', 502, $payment, true);
            }
        } else {
            return ApiRes::fail('Failed to obtain transaction ID: ' . $paymentModel->transaction_id, 502, $payment, true);
        }

        return ApiRes::fail('Failed to update ', 502, $payment, true);
    }


    public static function updateAuthorizeTransactions($firstSettlementDate, $lastSettlementDate, $accountId)
    {
        /* Create a merchantAuthenticationType object with authentication details
       retrieved from the constants file */
        $account = PaymentAccount::findOrFail($accountId);
        if (!$account) return "No payment found";
        //        dd(env($payment->paymentAccount->data[0]));
        $security_key = DecryptHelper::decryptdata(env($account->data[1]));
        $loginId = DecryptHelper::decryptdata(env($account->data[0]));


        $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
        $merchantAuthentication->setName($loginId);
        $merchantAuthentication->setTransactionKey($security_key);


        // Set the transaction's refId
        $refId = 'ref' . time();

        $request = new AnetAPI\GetSettledBatchListRequest();
        $request->setMerchantAuthentication($merchantAuthentication);
        $request->setIncludeStatistics(true);

        // Both the first and last dates must be in the same time zone
        // The time between first and last dates, inclusively, cannot exceed 31 days.
        $request->setFirstSettlementDate($firstSettlementDate);
        $request->setLastSettlementDate($lastSettlementDate);


        $controller = new AnetController\GetSettledBatchListController($request);


        $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::PRODUCTION);


        $transactions = [];
        if (($response != null) && ($response->getMessages()->getResultCode() == "Ok")) {

            foreach ($response->getBatchList() as $batch) {


                $batchId = $batch->getBatchId();
                $request = new AnetAPI\GetTransactionListRequest();
                $request->setMerchantAuthentication($merchantAuthentication);
                $request->setBatchId($batchId);

                $controller = new AnetController\GetTransactionListController($request);

                //Retrieving transaction list for the given Batch Id
                $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::PRODUCTION);

                if (($response != null) && ($response->getMessages()->getResultCode() == "Ok")) {

                    $trans = $response->getTransactions();
                    if ($trans == null || empty($trans)) {
                        continue;
                    }


                    $transactions = array_merge($transactions, $trans);

                    //                    foreach ($response->getTransactions() as $transaction) {
                    //                        $transactions[] = $transaction;
                    //
                    //
                    //                    }
                } else {
                    //                    echo "ERROR :  Invalid response\n";
                    //                    $errorMessages = $response->getMessages()->getMessage();
                    //                    echo "Response : " . $errorMessages[0]->getCode() . "  " .$errorMessages[0]->getText() . "\n";
                }
            }


            return ApiRes::success("Fetched successfully!", 200, $transactions, true);
        } else {
            $errorMessages = $response->getMessages()->getMessage();
            return ApiRes::fail("Response : " . $errorMessages[0]->getCode() . "  " . $errorMessages[0]->getText() . "\n", 502, $errorMessages, true);
        }
    }

    public static function handleAfterSuccess($invoice, $transactionId, $transaction, $request, $paymentAccount)
    {
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'transaction_id' => $transactionId,
            'amount' => $invoice->amount,
            'transaction_time' => Carbon::now(),
            'description' => $invoice->description,
            'client_ip_address' => $request->ip_address,
            'status' => "paid",
            'payment_type_id' => 1,
            'charge_object' => serialize($transaction),
            'account_id' => $paymentAccount->id,
            'cc_type' => $request->card_type
        ]);
        try {
            if ($payment) {
                Customer::firstOrCreate([
                    'lead_id' => $invoice->lead_id
                ], [
                    'lead_id' => $invoice->lead_id,
                    'created_by' => $invoice->created_by,
                    "up_seller_id" => $request->upseller,
                    "account_manager_id" => $request->aManager
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error($e->getMessage(), ["Error occered in cc_type save"]);
        }

        if ($invoice->should_send_contract) {
            ESignatureHelper::sendContractToClient($invoice);
        }
        ProjectMilestone::where('invoice_id', $invoice->id)->update([
            'status' => 'active',
        ]);
        try {
            $data = array(
                'name' => $invoice->lead->name,
                'phonenumber' => $invoice->lead->phone,
                'address' => $request->address,
                'id' => $invoice->id,
                'description' => $invoice->description,
                'amount' => $invoice->amount,
                'brand' => $invoice->lead->brand,
                'currency' => $invoice->currencyRelation->sign,
                'payment_account' => $paymentAccount,
                'email' => $invoice->lead->email
            );

            EmailHelper::emailSender($data);
        } catch (\Exception $err) {
        }
        try {
            $payment_account = AccountMonthlyReport::where("created_year", Carbon::now()->year)
                ->where('created_month', Carbon::now()->month)->where('payment_account_id', $paymentAccount->id)
                ->first();
            if ($payment_account->remaining <= 100) {
                $user_ids = User::getByPermissions('report-list-all');
                NotificationHelper::sendNotification($user_ids, "The account limit is down for account '{$paymentAccount->name}'. Please upgrade your account limit and the remaining amount is '{$payment_account->remaining}' .", '/report/accounts', "Account Limit!", 'Account', ['web', 'browser']);
            }
            NotificationHelper::sendNotification([$invoice->created_by], "Payment for invoice ID '{$invoice->id}' from client '{$invoice->lead->name}' for amount '{$invoice->amount}' has been successfully received!", "/payment?payment_id={$payment->id}", "Successful Payment", 'Payment', ['web', 'browser']);
        } catch (\Exception $er) {
        }


        try {
            $message = "We have received your payment of " . $invoice->amount . " " . $invoice->currencyRelation->name . " for invoice Id# " . $invoice->id . ". Your billing descriptor Charges will appear as " . $paymentAccount->descriptor . " on your billing statement.";
            MessagesHelper::send($message, $invoice->lead->phone);
        } catch (\Exception $er) {
        }
        try {
            $invoice->lead->status = 1;
            $invoice->lead->save();
        } catch (\Exception $e) {
        }

        $inv = Invoice::where('id', $invoice->id)->first();
        $inv->status = "paid";
        $inv->save();
        $customerCheck = Customer::where(["lead_id" => $invoice->lead->id])->first();
        if (empty($customerCheck))
            Customer::firstOrCreate([
                'lead_id' => $invoice->lead->id
            ], [
                'lead_id' => $invoice->lead->id,
                'created_by' => $inv->created_by,
                'os_percentage' => 20,
            ]);


        return true;
    }

    public static function createPaymentHistory(Payment $payment)
    {
        try {
            $payment->load(['invoice' => function ($q) {
                $q->with(['currencyRelation', 'agents']);
            }]);
            $invoice = $payment->invoice;


            if ($invoice->currencyRelation->name == "usd") {
                $convertedAmount = $payment->amount;
                $convertedRefundAmount = $payment->refund_amount;
            } else {
                $conversionResult = PaymentHelper::currencyConvertor($payment->amount, $invoice->currencyRelation->name);
                $conversionResultForRefund = PaymentHelper::currencyConvertor($payment->refund_amount, $invoice->currencyRelation->name);
                if ($conversionResult['status']) {
                    $convertedAmount = $conversionResult['data']['amount'];
                } else {
                    $convertedAmount = $payment->amount;
                }

                if ($conversionResultForRefund['status']) {
                    $convertedRefundAmount = $conversionResultForRefund['data']['amount'];
                } else {
                    $convertedRefundAmount = $payment->refund_amount;
                }
            }

            $paymentHistoryData = [
                'payment_id' => $payment->id,
                'invoice_id' => $payment->invoice_id,
                'transaction_id' => $payment->transaction_id,
                'payment_status_date' => $payment->payment_status_date,
                'payment_status_reason' => $payment->payment_status_reason,
                'payment_status_id' => $payment->payment_status_id,
                'user_ip' => $payment->user_ip,
                'payment_status' => 'success',
                // if payment status is card then we we user transcation time else we use invoice date created_at
                // payment_type_id 1 means card
                'transaction_time' => $payment->payment_type_id == 1 ? $payment->transaction_time : $invoice->created_at->format('Y-m-d H:i:s'),
                'refund_date' => $payment->payment_status_date ? Carbon::parse($payment->payment_status_date)->format('Y-m-d') : NULL
            ];
            if ($invoice->agents->count() > 0) {
                foreach ($invoice->agents as $agent) {
                    $paymentHistoryData = array_merge(
                        $paymentHistoryData,
                        [
                            'user_id' => $agent->agent_id,
                            'amount' => $invoice->currencyRelation->name == "usd" ? $agent->amount :   PaymentHelper::currencyConvertor($agent->amount, $invoice->currencyRelation->name),
                            'refund_amount' => empty($payment->refund_amount) ? null : $convertedRefundAmount,
                            'team_id' =>  SalesTeamMember::where('user_id', $agent->agent_id)->value('sale_team_id')
                        ]
                    );
                    $paymentHistory = PaymentHistory::create($paymentHistoryData);
                }
            } else {
                $paymentHistoryData = array_merge(
                    $paymentHistoryData,
                    [
                        'user_id' => $invoice->user_id,
                        'amount' => $convertedAmount,
                        'refund_amount' => empty($payment->refund_amount) ? null : $convertedRefundAmount,
                        'team_id' => SalesTeamMember::where('user_id', $invoice->user_id)->value('sale_team_id')

                    ]
                );
                $paymentHistory = PaymentHistory::create($paymentHistoryData);
                Log::create([
                    'log_name' => 'payment_history_log',
                    'description' => 'Journey started ',
                    'causer_type' => 'App\Models\PaymentHistory',
                    'causer_id' => $paymentHistory->id,
                    'properties' => json_encode($paymentHistory),
                    'auth_id' => null,
                ]);
            }
        } catch (Exception $e) {
        }
    }

    public static function currencyConvertor($amount, $fromCurrency, $toCurrency = "USD"): array
    {
        $client = new Client();
        $response = $client->get("https://api.exchangerate-api.com/v4/latest/{$fromCurrency}");
        $data = json_decode($response->getBody(), true);

        if (!isset($data['rates'][$toCurrency])) {
            return ['status' => false, 'message' => 'Conversion rate not found', []];
        }

        $amount = $amount * $data['rates'][$toCurrency];
        return [
            'status' => true,
            'message' => "Conversion from $fromCurrency to $toCurrency",
            'data' => ["amount" => $amount]
        ];
    }
}
