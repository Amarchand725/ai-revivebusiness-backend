<?php

namespace App\Http\Controllers\Api\Payment;

use App\Enum\InvoiceStatusEnum;
use App\Enum\PriorityEnum;
use App\Http\Requests\NmiPaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Mail\CustomerCredentialEmail;
use App\Mail\CustomerWelcomeEmail;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Status;
use App\Models\PaymentAccount;
use App\Models\Subscription;
use App\Models\Task;
use App\Models\User;
use App\Services\NmiService;
use App\Services\PaymentGatewayService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * NMI gateway endpoints. All shared charge/webhook orchestration lives in
 * PaymentGatewayController; only NMI specifics stay here.
 */
class NmiController extends PaymentGatewayController
{
    protected function getPaymentService(PaymentAccount $account): PaymentGatewayService
    {
        return new NmiService($account);
    }

    /**
     * Return the Collect.js form data an invoice needs to render the NMI card
     * form (public tokenization key + invoice/amount/billing details).
     */
    public function getPaymentFormData(Invoice $invoice)
    {
        if (! $invoice->account) {
            return errorResponse('No payment account is configured for this invoice.', 422);
        }

        $publicKey = $this->getPaymentService($invoice->account)->getPublicApiKey();

        // A paid invoice is treated as an expired link (same "link expired" message).
        $expired = $invoice->status === InvoiceStatusEnum::PAID->value
            || (bool) ($invoice->expires_at && Carbon::parse($invoice->expires_at)->isPast());

        return successResponse([
            'amount' => $invoice->amount,
            'public_key' => $publicKey,
            'expired' => $expired,
        ], 'Payment form data.');
    }

    /**
     * Render the hosted card-entry page for an invoice (public link). A paid or
     * expired invoice shows the invalid page instead (410 Gone).
     */
    public function show(Invoice $invoice)
    {
        $invoice->load(['order.lead.brand', 'account', 'currency']);

        // A paid invoice link is treated the same as an expired one. Returned
        // with 200 so the paysecure proxy passes the HTML through (it wraps any
        // >= 400 response in JSON).
        $expired = $invoice->status === InvoiceStatusEnum::PAID->value
            || ($invoice->expires_at && Carbon::parse($invoice->expires_at)->isPast());

        if ($expired) {
            return response()->view('payment-page.invalid', ['reason' => 'expired']);
        }

        return view('payment-page.nmi', [
            'invoice' => $invoice,
            'customer' => $invoice->order?->lead,
            'clientIp' => request()->ip(),
            'notAllowedCards' => [],
            'chargeUrl' => url('/api/nmi/' . $invoice->uuid . '/process-payment'),
        ]);
    }

    /**
     * Self-hosted thank-you page shown after a successful payment.
     */
    public function thankYou(Request $request)
    {
        return view('payment-page.thank-you', [
            'transactionId' => $request->query('transaction_id'),
            'status' => $request->query('status'),
        ]);
    }

    /**
     * Charge an invoice via NMI (public — customer pays through the invoice link).
     * Sale + card vault; on success the invoice is marked paid and the order's
     * status / recurring subscriptions are handled by the gateway service.
     */
    public function processPayment(NmiPaymentRequest $request, Invoice $invoice)
    {
        // A paid invoice link is treated the same as an expired one.
        if ($invoice->status === InvoiceStatusEnum::PAID->value
            || ($invoice->expires_at && Carbon::parse($invoice->expires_at)->isPast())) {
            return errorResponse('This payment link has expired.', 400);
        }

        if (! $invoice->account) {
            return errorResponse('No payment account is configured for this invoice.', 422);
        }

        try {
            $cardData = $request->cardData();
            $token = $cardData['payment_token'] ?? '';

            $meta = [
                'billing' => $request->billingData(),
                'card' => $cardData,
                'card_meta' => [
                    'name' => $request->input('cardholder_name'),
                    'exp_month' => $request->input('exp_month'),
                    'exp_year' => $request->input('exp_year'),
                    'last4' => $request->input('last4'),
                    'cc_type' => $request->input('cc_type'),
                ],
                'client_ip' => $request->ip(),
            ];

            $invoice = $this->processCharge($invoice, $token, (float) $invoice->amount, $meta);

            if (in_array($invoice->status, ['paid', 'partial']) && $invoice->order?->lead) {
                try {
                    $lead = $invoice->order->lead;
                    $this->storeCustomer($lead);
                    $this->storeTask($lead, $invoice->order);
                } catch (\Throwable $fulfillmentError) {
                    // The gateway charge is already committed. Do not turn a local
                    // fulfillment failure into a generic payment failure response.
                    Log::error('Post-payment fulfillment failed', [
                        'invoice' => $invoice->uuid,
                        'error' => $fulfillmentError->getMessage(),
                    ]);
                }
            }

            return successResponse(InvoiceResource::make($invoice), 'Payment processed successfully.');
        } catch (\Throwable $e) {
            // Catch Throwable (not just Exception) so PHP Errors surface a real
            // message instead of an empty production 500.
            Log::error('NMI payment failed', ['invoice' => $invoice->uuid, 'error' => $e->getMessage()]);

            return errorResponse($e->getMessage() ?: 'Payment failed. Please try again.', 500);
        }
    }

    protected function storeCustomer(Lead $lead): Customer
    {
        $plainPassword = Str::random(10);

        $statusId = Status::where('model', 'Customer')
            ->where('name', 'active')
            ->value('id');

        if (! empty($lead->email)) {
            $model = Customer::where('email', $lead->email)->first();
        } else {
            $model = Customer::where('lead_id', $lead->id)->first();
        }

        if (! $model) {

            $email = $lead->email ?: fake()->unique()->safeEmail();

            $model = new Customer();
            $model->status_id = $statusId;
            $model->lead_id = $lead->id;
            $model->name = $lead->name;
            $model->username = Str::slug($lead->name) . '-' . uniqid();
            $model->email = $email;
            $model->phone = $lead->phone;
            $model->password = Hash::make($plainPassword);
            $model->save();

            $model->syncRoles(['Customer']);

            // Mail code...
            $company = Company::where('name', config('app.company'))->first();

            // Only send to the customer's real lead email. A generated placeholder
            // address is used for the local account, but is not a valid recipient.
            $recipientEmail = trim((string) $lead->email);
            if ($recipientEmail !== '') {
                try {
                    Mail::to($recipientEmail)->queue(new CustomerWelcomeEmail($model, $company));
                    Log::info('Customer welcome email queued', ['customer_id' => $model->id]);
                } catch (\Throwable $mailError) {
                    Log::error('Customer welcome email could not be queued', [
                        'customer_id' => $model->id,
                        'error' => $mailError->getMessage(),
                    ]);
                }

                try {
                    Mail::to($recipientEmail)->queue(new CustomerCredentialEmail($model));
                    Log::info('Customer credentials email queued', ['customer_id' => $model->id]);
                } catch (\Throwable $mailError) {
                    Log::error('Customer credentials email could not be queued', [
                        'customer_id' => $model->id,
                        'error' => $mailError->getMessage(),
                    ]);
                }
            }
        }

        return $model;
    }

    protected function storeTask($lead, $order)
    {
        if (! $lead || ! $order || $order->orderServices->isEmpty()) {
            return null;
        }

        $statusId = Status::where('model', 'Task')->where('name', 'pending')->value('id');
        $memberStatusId = Status::where('model', 'TaskUser')->where('name', 'active')->value('id');
        $responsibleId = User::where('email', config('tasks.defaults.responsible_email'))->value('id');
        $observerIds = User::whereIn('email', config('tasks.defaults.observers_emails', []))->pluck('id');
        $assigneeIds = User::whereIn('email', config('tasks.defaults.assignees_emails', []))->pluck('id');
        $lastTask = null;

        foreach ($order->orderServices as $orderService) {
            $task = Task::firstOrCreate(
                ['lead_id' => $lead->id, 'service_id' => $orderService->service_id],
                [
                    'status_id' => $statusId,
                    'responsible_id' => $responsibleId,
                    'title' => $lead->name,
                    'priority' => PriorityEnum::HIGH->value,
                    'description' => "Task created for {$lead->name}. Please review the assigned service, verify the required information and documents, and complete the necessary steps.",
                ]
            );

            $task->observers()->syncWithoutDetaching(
                $observerIds->mapWithKeys(fn ($id) => [$id => [
                    'role' => 'observer', 'assigned_at' => now(), 'status_id' => $memberStatusId,
                ]])->all()
            );
            $task->assignees()->syncWithoutDetaching(
                $assigneeIds->mapWithKeys(fn ($id) => [$id => [
                    'role' => 'assignee', 'assigned_at' => now(), 'status_id' => $memberStatusId,
                ]])->all()
            );

            if ($task->wasRecentlyCreated && $task->responsible) {
                $link = rtrim(config('app.frontend_url', env('FULL_APP_URL')), '/') . '/tasks/' . $task->uuid;
                $message = "You are responsible for this task '{$task->title}'.";
                $task->notifyUser($task->responsible, 'Assigned a task as responsible', $message, $link, 'added_to_task', [
                    '_deduplication_key' => 'task:'.$task->getKey().':responsible:'.$task->responsible->getKey(),
                ]);

                if ($task->responsible->onesignal_player_id) {
                    sendOneSignal(
                        $task->responsible->onesignal_player_id,
                        'Assigned a task as responsible',
                        $message,
                        $link,
                        'task:'.$task->getKey().':responsible-push:'.$task->responsible->getKey()
                    );
                }
            }

            $lastTask = $task;
        }

        return $lastTask;
    }

    /**
     * NMI webhook — handles recurring subscription charges.
     */
    public function webhook(Request $request)
    {
        try {
            return response()->json($this->processWebhook($request->all()));
        } catch (Exception $e) {
            Log::error('NMI webhook processing failed', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Find the local subscription from webhook fields: our gateway subscription
     * id, or the metadata (uuid / id) we attached at subscription creation.
     */
    protected function resolveWebhookSubscription(array $payload): ?Subscription
    {
        $gatewayId = $payload['subscription_id'] ?? null;
        if ($gatewayId && $sub = Subscription::where('gateway_id', $gatewayId)->first()) {
            return $sub;
        }

        $uuid = $payload['merchant_defined_field_1'] ?? $payload['orderid'] ?? null;
        if ($uuid && $sub = Subscription::where('uuid', $uuid)->first()) {
            return $sub;
        }

        $id = $payload['merchant_defined_field_3'] ?? null;
        if ($id && $sub = Subscription::find($id)) {
            return $sub;
        }

        return null;
    }
}
