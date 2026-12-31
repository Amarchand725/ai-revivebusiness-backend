<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Helpers\EmailHelper;
use App\Helpers\ApiRes;
use App\Helpers\PaymentHelper;
use App\Helpers\DecryptHelper;
use App\Http\Controllers\Controller;
use App\Jobs\UpdateCcTypeOfPaymentJob;
use App\Models\Brand;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Log as LogCustom;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\PaymentAllocation;
use App\Models\PaymentError;
use App\Models\PaymentType;
use App\Models\Source;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryContract;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class NmiController extends Controller
{
    public function __construct(
        protected TaskRepositoryContract $taskRepository,
        protected string $taskModel = 'Task',
    ) {}

    public function charge(Request $request)
    {
        set_time_limit(5000);
        $validator = Validator::make($request->all(), [
            'card_token' => 'required',
            'invoice_token' => 'required|exists:invoices,token',
            'zip_code' => 'required|max:10|min:4',
            'address' => 'required|max:200',
            'city' => 'required|max:200',
            'state' => 'required|max:200',
        ]);

        if ($validator->fails()) {
            return ApiRes::fail("validation fail", 400, $validator->errors()->all());
        }
        
        $invoice = Invoice::with("account.paymentGateway", 'currency', 'lead.brand')->where('token', $request->invoice_token)->first();
        LogCustom::create([
            'log_name' => 'payment_journey_log',
            'description' => 'Journey started ',
            'causer_type' => 'App\Models\Invoice',
            'causer_id' => $invoice->id,
            'properties' => json_encode($invoice),
        ]);

        $paymentAccount = $invoice->account;

        if (!PaymentHelper::validatePaymentAccount($paymentAccount->id, $invoice->id)) {
            $returnMsg = "You invoice has been expired due to Merchant error on our side please contact support to resolve this issue!";
            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => 'PaymentHelper::validatePaymentAccount',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => $returnMsg,
            ]);
            return ApiRes::fail("Invoice expired", 501, [$returnMsg]);
        }

        if ($paymentAccount->status != "active") {
            $invoice->status = "expired";
            $invoice->save();

            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => '$paymentAccount->status != "active")',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($invoice),
            ]);
            try {
                LogCustom::create([
                    'log_name' => 'invoice_expired',
                    'description' => 'Invoice is expired due to selected account is no more active',
                    'causer_type' => 'App\Models\Invoice',
                    'causer_id' => $invoice->id,
                    'properties' => null,
                ]);
            } catch (Exception $e) {
                Log::error("Something went wrong while creating log in db invoice_id: " . $invoice->id, [$e->getMessage()]);
            }
            return ApiRes::fail("Link Expired", 500, ["Link has been expired"]);
        }

        $paymentAccountData = $paymentAccount->data;
        $secKey = empty(DecryptHelper::getEnv($paymentAccountData[0])) ? null : DecryptHelper::decryptdata(DecryptHelper::getEnv($paymentAccountData[0]));

        // Validate security key
        if (empty($secKey)) {
            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => 'Security key is empty or failed to decrypt',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode(['payment_account_id' => $paymentAccount->id]),
            ]);
            return ApiRes::fail("Payment configuration error", 501, ["Payment account is not properly configured. Please contact support."]);
        }

        $allowedErrors = 2;
        $paymentErrors = PaymentError::where('invoice_id', $invoice->id)->count();

        if ($paymentErrors >= $allowedErrors) {
            $invoice->status = "expired";
            $invoice->save();
            try {
                LogCustom::create([
                    'log_name' => 'invoice_expired',
                    'description' => 'Invoice is expired due to paymentErrors >= allowedErrors',
                    'causer_type' => 'App\Models\Invoice',
                    'causer_id' => $invoice->id,
                    'properties' => null,
                ]);
            } catch (Exception $e) {
                Log::error("Something went wrong while creating log in db invoice_id: " . $invoice->id, [$e->getMessage()]);
            }
            try {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/invoices/' . $invoice->uuid;
                $invoice->notifyUser(
                    $invoice->author_id,
                    'Payment Expired',
                    "Payment invoice for invoice ID '{$invoice->id}' has been expired!",
                    $link,
                    'payment_expired'
                );
            } catch (Exception $er) {
            }
            return ApiRes::fail("Link expired due to multiple failed attempts Kindly contact with your support agent", 401, ["Link expired due to multiple failed attempts Kindly contact with your support agent"]);
        }

        LogCustom::create([
            'log_name' => 'payment_journey_log',
            'description' => 'new AuthorizeNetController',
            'causer_type' => 'App\Models\Invoice',
            'causer_id' => $invoice->id,
            'properties' => json_encode($invoice),
        ]);

        $payload = [
            'security_key' => $secKey,
            'type' => 'sale',
            'amount' => $invoice->amount,
            'first_name' => $invoice->lead->name,
            'last_name' => '',
            'email' => $invoice->lead->email,
            'currency' => $invoice->currency->name,
            'zip' => $request->zip_code,
            'address1' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'payment_token' => $request->card_token,
            'merchant_defined_field_1' => $invoice->id,
        ];

        // Add processor_id if available
        if (isset($paymentAccountData[2])) {
            $processor = DecryptHelper::getEnv($paymentAccountData[2]);
            if (!empty($processor)) {
                $payload['processor_id'] = DecryptHelper::decryptdata($processor);
            }
        }

        try {
            $doPost = $this->_doPost($payload);
            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => 'do post response of curl payment ',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($doPost),
            ]);
        } catch (Exception $e) {
            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => 'error response of curl payment ' . $e->getMessage() . " on line " . $e->getLine(),
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($e),
            ]);

            return ApiRes::fail("Payment error", 501, $e);
        }

        // Check if authentication still failed after retries
        if (isset($doPost['response_code']) && $doPost['response_code'] == "300") {
            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => 'Authentication failed after all retry attempts',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($doPost),
            ]);

            $this->expireLink($doPost['responsetext'] . ' (Authentication Error)', $invoice->id, $request->ip_address, $invoice->author_id);
            return ApiRes::fail("Authentication error with payment gateway. Please contact support.", 400, $doPost);
        }

        if ($doPost['response_code'] == "100") {
            LogCustom::create([
                'log_name' => 'payment_journey_log',
                'description' => 'received response of curl 100 which means success response ',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($doPost),
            ]);
            try {
                try {
                    LogCustom::create([
                        'log_name' => 'payment_journey_log',
                        'description' => 'trying to create payment ',
                        'causer_type' => 'App\Models\Invoice',
                        'causer_id' => $invoice->id,
                        'properties' => json_encode($doPost),
                    ]);

                    $invoice->zip_code = $request->zip_code;
                    $invoice->address = $request->address;
                    $invoice->state = $request->state;
                    $invoice->status = 'paid';
                    $invoice->save();

                    $payment = Payment::updateOrCreate(
                        [
                            'transaction_id' => $doPost['transactionid'],
                            'payment_account_id' => $paymentAccount->id
                        ],
                        [
                            'invoice_id' => $invoice->id,
                            'payment_type_id' => $invoice->payment_type_id ?? null,
                            'gateway_id' => $invoice->account->payment_gateway_id ?? null,
                            'payment_account_id' => $paymentAccount->id,
                            'amount' => $invoice->amount,
                            'transaction_id' => $doPost['transactionid'],
                            'transaction_time' => Carbon::now(),
                            'note' => $invoice->description,
                            'client_ip' => $request->ip_address,
                            'status' => "paid",
                            'response' => serialize($doPost),
                        ]
                    );

                    if($payment){
                        PaymentAllocation::create([
                            'payment_id' => $payment->id,
                            'invoice_id' => $invoice->id,
                            'amount_applied' => $invoice->amount,
                        ]);

                        // =========================
                        // RECALCULATE (IMPORTANT)
                        // =========================
                        $paidAmount = PaymentAllocation::where('invoice_id', $invoice->id)->sum('amount_applied');

                        $dueAmount = $invoice->total_amount - $paidAmount;

                        $invoice->update([
                            'paid_amount' => $paidAmount,
                            'due_amount' => max(0, $dueAmount),
                            'status' => $dueAmount <= 0
                                ? 'paid'
                                : ($paidAmount > 0 ? 'partial' : 'unpaid'),
                        ]);
                        
                        $invoice->refresh();

                        //creating paid invoice task if not created already.
                        if (in_array($invoice->status, ['paid', 'partial'])) {

                            $lead = $invoice->lead;

                            $statusId = Status::where('model', 'Task')
                                ->where('name', 'pending')
                                ->value('id');

                            $responsibleId = User::where('email', config('system.website_lead_assignee_email'))
                                ->value('id');

                            // Get existing pending tasks once
                            $existingServiceIds = Task::where('lead_id', $lead->id)
                                ->where('status_id', $statusId)
                                ->pluck('service_id')
                                ->toArray();

                            foreach ($lead->services as $lead_service) {

                                if (in_array($lead_service->service_id, $existingServiceIds)) {
                                    continue;
                                }

                                $this->taskRepository->storeModel([
                                    'status_id'        => $statusId,
                                    'service_id'       => $lead_service->service_id,
                                    'lead_id'          => $lead->id,
                                    'responsible_id'   => $responsibleId,
                                    'title'            => $lead->name,
                                    'priority'         => 'medium',
                                    'description'      => $lead->description,
                                    'save_as_template' => 0,
                                ]);
                            }
                        }
                        //creating paid invoice task if not created already.
                    }

                    LogCustom::create([
                        'log_name' => 'payment_journey_log',
                        'description' => 'payment record created successfully with id  ' . $payment->id,
                        'causer_type' => 'App\Models\Invoice',
                        'causer_id' => $invoice->id,
                        'properties' => json_encode($payment),
                    ]);
                    try {
                        if ($payment) {
                            LogCustom::create([
                                'log_name' => 'payment_journey_log',
                                'description' => 'payment found and trying to update cc type with id  ' . $payment->id,
                                'causer_type' => 'App\Models\Invoice',
                                'causer_id' => $invoice->id,
                                'properties' => json_encode($payment),
                            ]);
                            //                           7508579075
                            UpdateCcTypeOfPaymentJob::dispatch($payment);
                            LogCustom::create([
                                'log_name' => 'payment_journey_log',
                                'description' => 'here we are to create customer in new nmi controller charge',
                                'causer_type' => 'App\Models\Payment',
                                'causer_id' => null,
                                'properties' => json_encode($payment),
                            ]);
                        }
                    } catch (Exception $e) {
                        LogCustom::create([
                            'log_name' => 'payment_journey_log',
                            'description' => 'multi try fail of new nmi controller online 282 due to  ' . $e->getMessage(),
                            'causer_type' => 'App\Models\Payment',
                            'causer_id' => null,
                            'properties' => json_encode($payment),
                        ]);
                        Log::error($e->getMessage(), ["Error occered in cc_type save"]);
                    }
                } catch (Exception $e) {
                    Log::error($e->getMessage(), []);
                }

                try {
                    // Attempt to fetch 3rd-party lead/package data (non-blocking; null if unavailable)
                    // $leadApiData = $this->fetchThirdPartyLeadData(
                    //     $invoice->lead->brand->url ?? null,
                    //     $invoice->lead_id
                    // );

                    $data = array(
                        'name' => $invoice->lead->name,
                        'phonenumber' => $invoice->lead->phone,
                        'address' => $request->address,
                        'id' => $invoice->id,
                        'description' => $invoice->description,
                        'amount' => $invoice->amount,
                        'brand' => $invoice->lead->brand,
                        'currency' => $invoice->currency->sign,
                        'payment_account' => $paymentAccount,
                        'email' => $invoice->lead->email,
                        'invoice' => $invoice,
                    );

                    EmailHelper::emailSender($data);
                } catch (Exception $err) {
                }
            } catch (Exception $e) {}

            $doPost = array_merge($doPost, [
                'name' => $invoice->lead->name ?? '',
            ]);
            return ApiRes::success("Payment successfully charged!", 200, $doPost);
        } else {
            $this->expireLink($doPost['responsetext'], $invoice->id, $request->ip_address, $invoice->author_id);
            return ApiRes::fail("Payment not successful", 400, $doPost);
        }
    }

    public function expireLink($error, $invoice_id, $customer_ip, $author_id)
    {
        PaymentError::create([
            'error' => $error,
            'invoice_id' => $invoice_id,
            'customer_ip' => $customer_ip,
        ]);
        try {
            // NotificationHelper::sendNotification([$created_by], "There was an error processing the payment for invoice ID '{$invoice_id}'.", 'payment-errors?page=1', "Payment Error", 'Payment', ['web', 'browser']);
            $invoice = Invoice::where('id', $invoice_id)->first();
            $link = rtrim(env('FULL_APP_URL'), '/') . '/invoices/' . $invoice->uuid;
            $invoice->notifyUser(
                $invoice->author_id,
                'Payment Error',
                "There was an error processing the payment for invoice ID '{$invoice_id}'.",
                $link,
                'payment_error'
            );
        } catch (Exception $er) {
            // Handle the exception if necessary
        }
    }

    public function _doPost(array $payload, $retryCount = 0, $maxRetries = 1)
    {
        $client = new Client([
            'base_uri' => 'https://secure.networkmerchants.com/api/',
            'timeout'  => 35,
            'verify'   => true,
        ]);

        try {
            // Validate security key before making the request
            if (empty($payload['security_key'])) {
                Log::error('NMI Payment Error: Security key is empty');
                return [
                    'response' => '3',
                    'responsetext' => 'Authentication Failed - Security key is missing',
                    'response_code' => '300',
                    'error' => 'Security key is missing'
                ];
            }

            // Send POST request
            $response = $client->post('transact.php', [
                'form_params' => $payload,
            ]);

            // Get raw response body
            $body = (string) $response->getBody();

            // Parse response: key=value&key=value format
            $result = [];
            parse_str($body, $result);

            // Check for authentication failure (response code 300) and retry
            if (isset($result['response_code']) && $result['response_code'] == '300' && $retryCount < $maxRetries) {
                $retryCount++;
                $waitTime = 5; // Exponential backoff: 2, 4, 8 seconds

                Log::warning("NMI Authentication Failed (Attempt {$retryCount}/{$maxRetries}). Retrying in {$waitTime} seconds...", [
                    'response' => $result,
                    'payload_keys' => array_keys($payload) // Log payload structure without sensitive data
                ]);

                // Wait before retrying
                sleep($waitTime);

                // Retry the request
                return $this->_doPost($payload, $retryCount, $maxRetries);
            }

            return $result;
        } catch (Exception $e) {
            Log::error('Payment API Error: ' . $e->getMessage());

            // Retry on network errors if we haven't exceeded max retries
            if ($retryCount < $maxRetries) {
                $retryCount++;
                $waitTime = pow(3, $retryCount);

                Log::warning("NMI Network Error (Attempt {$retryCount}/{$maxRetries}). Retrying in {$waitTime} seconds...", [
                    'error' => $e->getMessage()
                ]);

                sleep($waitTime);
                return $this->_doPost($payload, $retryCount, $maxRetries);
            }

            return ['error' => $e->getMessage()];
        }
    }

    public function refund($payment)
    {
        $transactionid = $payment->TRAN_ID;

        $amount = $payment->AMOUNT;

        if ($payment->account == null) return false;

        $paymentAccountData = $payment->account->data;
        $secKey = DecryptHelper::decryptdata(DecryptHelper::getEnv($paymentAccountData[0]));

        $payload = [
            'security_key'   => $secKey,
            'transactionid'  => $transactionid,
            'type'           => 'refund',
        ];
        // Include amount only if greater than zero
        if ($amount > 0) {
            $payload['amount'] = number_format($amount, 2, '.', '');
        }
        $response = $this->_doPost($payload);
        if ($response['response_code'] == "100") {
            Payment::where('TRAN_ID', $transactionid)->update([
                "is_refunded" => true,
            ]);
            return redirect()->back()->with(['successMsg' => ['payment refunded successfully']]);
        } else {
            return redirect()->back()->withErrors([$response['responsetext']]);
        }
    }

    public function webhook(Request $request)
    {
        $webhookBody = $request->getContent();
        $headers = getallheaders();
        //            $file = fopen(public_path("webhook_nmi_testing_stage.txt"),"a");
        LogCustom::create([
            'log_name' => 'webhook_journey_log',
            'description' => 'Journey started ',
            'causer_type' => 'App\Models\Invoice',
            'causer_id' => null,
            'properties' => $webhookBody,
            'auth_id' => null,
        ]);
        $webhook = json_decode($webhookBody);

        //            dd($webhook->event_body->merchant->id);
        //            fwrite($file,$webhookBody);
        //            fclose($file);


        // &&
        // ($invoice != null && $invoice->amount == $webhook->event_body->requested_amount)
        switch ($webhook->event_type) {
            case 'transaction.sale.success':
                LogCustom::create([
                    'log_name' => 'webhook_journey_log',
                    'description' => 'Sales success started ',
                    'causer_type' => 'App\Models\Invoice',
                    'causer_id' => null,
                    'properties' => $webhookBody,
                    'auth_id' => null,
                ]);
                $payment = Payment::where('transaction_id', $webhook->event_body->transaction_id)->first();
                if ($payment) {
                    LogCustom::create([
                        'log_name' => 'webhook_journey_log',
                        'description' => 'Already exists payment with id:  ' . $payment->id,
                        'causer_type' => 'App\Models\Invoice',
                        'causer_id' => null,
                        'properties' => $webhookBody,
                        'auth_id' => null,
                    ]);
                    return ['success' => false, 'msg' => 'Payment is already exists'];
                }
                $invoice = null;
                LogCustom::create([
                    'log_name' => 'webhook_journey_log',
                    'description' => 'Invoice initieated with null',
                    'causer_type' => 'App\Models\Invoice',
                    'causer_id' => null,
                    'properties' => $webhookBody,
                    'auth_id' => null,
                ]);
                if (isset($webhook->event_body->merchant_defined_fields->{1})) {
                    LogCustom::create([
                        'log_name' => 'webhook_journey_log',
                        'description' => 'found merchant_defined_fields 1 in webhook',
                        'causer_type' => 'App\Models\Invoice',
                        'causer_id' => null,
                        'properties' => $webhookBody,
                        'auth_id' => null,
                    ]);
                    $invoice = Invoice::find($webhook->event_body->merchant_defined_fields->{1});

                    LogCustom::create([
                        'log_name' => 'webhook_journey_log',
                        'description' => 'finding invoice against invoice id given in merchant field',
                        'causer_type' => 'App\Models\Invoice',
                        'causer_id' => $invoice ? $invoice->id : null,
                        'properties' => $webhookBody,
                        'auth_id' => null,
                    ]);
                }

                LogCustom::create([
                    'log_name' => 'webhook_journey_log',
                    'description' => 'sending request to successSaleWebhook',
                    'causer_type' => 'App\Models\Invoice',
                    'causer_id' => $invoice ? $invoice->id : null,
                    'properties' => $webhookBody,
                    'auth_id' => null,
                ]);

                return $this->successSaleWebhook($payment, $webhook, $invoice);
                //                if (isset($webhook->event_body->merchant_defined_fields->{1})) {
                //                    return 'crm payment';
                //                } else {
                //                }
                break;
            case 'transaction.refund.success':
                $payment = Payment::where('transaction_id', $webhook->event_body->transaction_id)->first();
                $amount = str_replace('-', '', $webhook->event_body->action->amount);
                if ($payment) {
                    Log::info("refund amount: " . $amount, [json_encode($payment)]);
                    $payment->payment_status_date = Carbon::now();
                    $payment->payment_status = 'refund';
                    $payment->refund_amount = $amount;
                    $payment->save();
                }
                break;
            default:;
        }
        //        try{
        //        }catch(\Exception $e){
        //            Log::error("Webhook NMI Exception: ".$e->getMessage()." on line: ". $e->getLine() );
        //        }


        return true;

    }

    private function successSaleWebhook($payment, $webhook, $invoice)
    {
        $paymentAccounts = PaymentAccount::where('merchant_id', $webhook->event_body->merchant->id)->get();

        LogCustom::create([
            'log_name' => 'webhook_journey_log',
            'description' => 'found payment accounts now filtering with processors',
            'causer_type' => 'App\Models\Invoice',
            'causer_id' => $invoice ? $invoice->id : null,
            'properties' => json_encode($paymentAccounts),
        ]);

        $paymentAccount = PaymentAccount::where('name', 'Dummy NMI')->first();
        if (!$paymentAccount) {
            LogCustom::create([
                'log_name' => 'webhook_journey_log',
                'description' => 'dumy nmi not found trying to create dummy nmi account',
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice ? $invoice->id : null,
                'properties' => null,
            ]);
            $paymentAccount = PaymentAccount::create([
                'payment_method_id' => 1,
                'name' => 'Dummy NMI',
                'data' => null,
                'daily_limit' => 0,
                'monthly_limit' => 0,
                'status' => 'active',
                'payment_type_id' => 1,
            ]);

            LogCustom::create([
                'log_name' => 'webhook_journey_log',
                'description' => 'Dummy nmi created successfully with id ' . $paymentAccount->id,
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice ? $invoice->id : null,
                'properties' => json_encode($paymentAccount),
            ]);
        }
        if (count($paymentAccounts) > 1) {
            foreach ($paymentAccounts as $account) {
                if (isset($account->data[2]) && \App\Helpers\DecryptHelper::getEnv($account->data[2]) != "") {
                    if (DecryptHelper::decryptdata(\App\Helpers\DecryptHelper::getEnv($account->data[2])) == $webhook->event_body->processor_id) {
                        $paymentAccount = $account;
                    }
                }
            }
        } else if (count($paymentAccounts) == 1) {
            $paymentAccount = $paymentAccounts[0];
        }

        LogCustom::create([
            'log_name' => 'webhook_journey_log',
            'description' => 'final decided payment account  id is ' . $paymentAccount->id,
            'causer_type' => 'App\Models\Invoice',
            'causer_id' => $invoice ? $invoice->id : null,
            'properties' => json_encode($paymentAccount),
        ]);

        $type = " ";

        if ($invoice == null) {
            $clientName = "webhook payments";
            $clientEmail = 'directlead@xyz.com';
            $clientPhone = '12137861314';
            if (isset($webhook->event_body->billing_address->email)) {
                $clientEmail = $webhook->event_body->billing_address->email;
                $clientName = isset($webhook->event_body->billing_address->first_name) ? $webhook->event_body->billing_address->first_name . ' ' . $webhook->event_body->billing_address->last_name : $clientName;
                $clientPhone = $webhook->event_body->billing_address->phone ?? $clientPhone;
            }
            $lead = Lead::with('invoices')->where('email', $clientEmail)->first();

            if (!$lead) {
                $lead = Lead::create([
                    "name" => $clientName,
                    "email" => $clientEmail,
                    "phone" => $clientPhone,
                    "brief" => 'This lead is use to create friendly payment',
                    "brand_id" => Brand::where('name', 'Revive Pay')->value('id') ?? null,
                    "status" => Status::where('model', 'Lead')->where('name', 'Pending')->value('id') ?? null,
                    "source" => Source::where('name', 'social')->value('id') ?? null
                ]);
            }

            $currency = Currency::where('name', 'like', $webhook->event_body->currency)->first();
            $currency = $currency ? $currency->id : 1;
            $invoice = Invoice::create([
                'account_id' => $paymentAccount ? $paymentAccount->id : null,
                'payment_type_id' => PaymentType::where('name', 'card')->value('id'),
                'lead_id' => $lead->id,
                'currency' => $currency,
                'state' => $webhook->event_body->billing_address->state ?? 'null',
                'amount' => $webhook->event_body->action->amount,
                'description' => $webhook->event_body->order_description,
                'status' => 'paid',
            ]);

            Log::info("webhook Lead is: ", [json_encode($lead)]);
            $type = 'friendly';
        }

        $ccType = strtolower($webhook->event_body->card->cc_type);
        $cardNumber = isset($webhook->event_body?->card->cc_number) ? $webhook->event_body->card->cc_number : "0";

        if ($cardNumber[0]  == 5) {
            $ccType = 'mastercard';
        } elseif ($cardNumber[0] == 4) {
            $ccType = 'visa';
        }

        $paymentCreated = Payment::create([
            'invoice_id' => $invoice->id,
            'transaction_id' => $webhook->event_body->transaction_id,
            'amount' => $webhook->event_body->action->amount,
            'transaction_time' => Carbon::now(),
            'description' => $webhook->event_body->order_description ?? $invoice->description,
            'client_ip_address' => $webhook->event_body->action->ip_address,
            'status' => "paid",
            'payment_account_id' => $paymentAccount ? $paymentAccount->id : null,
            'payment_type_id' => 1,
            'payment_type' => $type,
            'cc_type' => $ccType
        ]);
        $invoice->status = 'paid';
        $invoice->save();
        Log::info("payment created", [json_encode($paymentCreated)]);
        if (!$paymentCreated) return ['success', false, 'msg' => 'failed to create payment'];
        return ['success' => true, 'msg' => 'Payment saved successfully!'];
    }

    /**
     * Silently fetches lead + package details from the brand's own CRM API.
     * Uses the same Basic-Auth credentials as the frontend "show-package-details" modal.
     * Returns null if the brand URL is missing, the API is unreachable, or data is invalid.
     *
     * @param  string|null  $brandUrl   e.g. "360trademarkprotection.net"
     * @param  int          $leadId     Local ERP lead ID passed to the 3rd-party API
     * @return array|null
     */
    private function fetchThirdPartyLeadData(?string $brandUrl, int $leadId): ?array
    {
        if (empty($brandUrl)) {
            return null;
        }

        try {
            $scheme = app()->environment('local') ? 'http' : 'https';
            $url    = "{$scheme}://{$brandUrl}/api/v1/leads/{$leadId}";

            $client = new Client(['timeout' => 10, 'verify' => true]);
            $username = config('services.third_party_lead.username');
            $password = config('services.third_party_lead.password');

            if (! $username || ! $password) {
                Log::warning('Third-party lead API credentials are not configured');

                return null;
            }

            $response = $client->get($url, [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($username . ':' . $password),
                    'Accept'        => 'application/json',
                ],
            ]);

            $decoded = json_decode((string) $response->getBody(), true);

            // Expect: { "status": true, "data": { "data": {...}, "packages": [...] } }
            if (!empty($decoded['status']) && !empty($decoded['data'])) {
                return $decoded['data']; // [ 'data' => [...], 'packages' => [...] ]
            }
        } catch (Exception $e) {
            Log::info("fetchThirdPartyLeadData failed for lead {$leadId} on {$brandUrl}: " . $e->getMessage());
        }

        return null;
    }
}