<?php

namespace App\Http\Controllers\Api\Brand;

use App\Enum\OrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrandLeadRequest;
use App\Models\BrandPaymentAccount;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\Service;
use App\Models\ServiceStatePrice;
use App\Models\Status;
use App\Models\User;
use App\Repositories\Contracts\CustomerRepositoryContract;
use App\Repositories\Contracts\LeadRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use phpseclib3\Crypt\Hash;
use Str;

class LeadController extends Controller
{
    public function __construct(
        protected LeadRepositoryContract $repo,
        protected OrderRepositoryContract $orderRepository,
        protected CustomerRepositoryContract $customerRepository,
        protected string $model = 'Lead',
        protected string $orderModel = 'OrderModel',
        protected string $customerModel = 'CustomerModel',
    ) {}

    /**
     * Store a lead coming from a brand website.
     *
     * The stepper saves on every step, so this endpoint must be idempotent:
     * when the request already carries a lead id (or the e-mail already has a
     * lead on this brand) the existing lead is updated instead of creating a
     * second one.
     */
    public function store(BrandLeadRequest $request)
    {
        $payload = $request->validated();

        $serviceStatePrice = ServiceStatePrice::where('id', $payload['service_state_price_plan_id'])->first();
        $payload['price'] = 0;
        $payload['govt_fee'] = 0;
        $payload['service_plan_id'] = null;
        if(!empty($serviceStatePrice)){
            $payload['price'] = $serviceStatePrice->price ?? 0;
            $payload['govt_fee'] = $serviceStatePrice->government_fee ?? 0;
            $payload['service_plan_id'] = $serviceStatePrice->service_plan_id ?? null;
        }

        // $serviceName = (string) $request->input('service_id');

        // $payload['service_id'] = $this->resolveServiceId($serviceName);

        // entity_relationships.user_id is NOT NULL, so a missing/unknown
        // WEBSITE_LEAD_ASSIGNEE_EMAIL must leave the lead unassigned rather
        // than push a null id into the sync. The key itself must always exist:
        // LeadRepository::storeModel() reads $payload['assignees'] unguarded.
        $assigneeEmail = config('system.website_lead_assignee_email');
        $assigneeId = $assigneeEmail
            ? User::where('email', $assigneeEmail)->value('id')
            : null;

        $payload['assignees'] = $assigneeId ? [$assigneeId] : [];

        try {
            $existing = $this->resolveExistingLead($request, $payload);

            $response = null;
            DB::transaction(function () use (&$response, $payload, $existing) {
                $leadResponse = $existing
                    ? $this->repo->updateModel($existing, $payload)
                    : $this->repo->storeModel($payload);

                $response = $this->createOrderIfPlanChosen($leadResponse, $payload)
                    ?? $leadResponse;
            });

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            // Without this the failure is invisible: the catch swallows the
            // exception before Laravel's handler can log it.
            report($e);

            return errorResponse($e->getMessage() ?: 'Unable to save the lead.', 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BrandLeadRequest $request, Lead $lead)
    {
        $payload = $request->validated();

        $serviceStatePrice = ServiceStatePrice::where('id', $payload['service_state_price_plan_id'])->first();
        $payload['price'] = $serviceStatePrice?->price ?? 0;
        $payload['govt_fee'] = $serviceStatePrice?->government_fee ?? 0;
        $payload['service_plan_id'] = $serviceStatePrice?->service_plan_id ?? null;

        if(!empty($serviceStatePrice->servicePlan)){
            $payload['plan'] = $serviceStatePrice->servicePlan?->name;
        }

        try {
            $response = null;

            DB::transaction(function () use (&$response, $payload, $lead) {
                $leadResponse = $this->repo->updateModel($lead, $payload);
                $response = $this->createOrderIfPlanChosen($leadResponse, $payload)
                    ?? $leadResponse;

                Log::info('Create Order Res: '. json_encode($response));
            });

            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            // Without this the failure is invisible: the catch swallows the
            // exception before Laravel's handler can log it.
            report($e);

            return errorResponse($e->getMessage() ?: 'Unable to save the lead.', 500);
        }
    }

    /**
     * Find the lead this request belongs to: by the id the stepper sends back,
     * otherwise by e-mail on the same brand. Returns null when it is a new lead.
     */
    protected function resolveExistingLead(BrandLeadRequest $request, array $payload): ?Lead
    {
        $leadId = $request->input('id') ?: $request->input('uuid');

        if (!empty($leadId)) {
            $lead = Lead::where('uuid', $leadId)->first();
            if ($lead) {
                return $lead;
            }
        }

        if (empty($payload['email'])) {
            return null;
        }

        return Lead::where('email', $payload['email'])
            ->where('brand_id', $payload['brand_id'] ?? null)
            ->first();
    }

    /**
     * The brand websites send an entity type ("llc", "dba", …) while the CRM
     * catalogue stores real service names, so the two have to be mapped.
     */
    protected const ENTITY_TYPE_SERVICES = [
        'llc' => 'Business Formation',
        'corporation' => 'Business Formation',
        'nonprofit' => 'Business Formation',
        'dba' => 'DBA formation',
    ];

    protected function resolveServiceId(?string $serviceName): ?int
    {
        $name = strtolower(trim((string) $serviceName));

        if ($name === '') {
            return null;
        }

        // A real service name wins, so a site that already sends one keeps working.
        $id = Service::whereRaw('LOWER(name) = ?', [$name])->value('id');

        if ($id) {
            return $id;
        }

        $mapped = self::ENTITY_TYPE_SERVICES[$name] ?? null;

        return $mapped
            ? Service::whereRaw('LOWER(name) = ?', [strtolower($mapped)])->value('id')
            : null;
    }

    /**
     * The order + invoice are only created once the visitor picked a plan
     * (last steps of the stepper). Returns null while there is nothing to bill.
     */
    protected function createOrderIfPlanChosen($leadResponse, array $payload)
    {
        if (!$leadResponse || empty($payload['plan']) || !isset($payload['price'])) {
            return null;
        }

        $lead = $leadResponse->refresh();
        Log::info('lead: '.$lead);
        $currencyId = Currency::where('name', 'USD')->value('id');
        $directAccountId = config('system.direct_account_id');
        $accountId = is_numeric($directAccountId)
            ? PaymentAccount::where('id', $directAccountId)->value('id')
            : null;
        $isDirectAccount = (bool) $accountId;
        $accountId = $accountId
            ?? BrandPaymentAccount::where('brand_id', $lead->brand_id)->value('payment_account_id')
            ?? null;
        $paymentTypeId = PaymentAccount::where('id', $accountId)->value('payment_type_id') ?? null;

        $total = (float) $payload['price'] + (float) ($payload['govt_fee'] ?? 0);

        $invoiceDescription = implode(PHP_EOL, [
            'Activity: ' . ($payload['activity'] ?? ''),
            'Number of owners: ' . ($payload['number_of_owner'] ?? ''),
            'Plan: ' . ($payload['plan'] ?? ''),
            'Price: $' . ($payload['price'] ?? ''),
            'State. Fee: $' . ($payload['govt_fee'] ?? ''),
            'Total Amount: $' . $total,
        ]);

        // syncServices() plucks `id` off each row and inserts it straight into
        // order_services.service_id, so an unresolved name must NOT be passed
        // through — that hits the foreign key and 500s the whole request.
        // $serviceId = $this->resolveServiceId($serviceName);
        $serviceId = $payload['service_id'];

        if (!$serviceId) {
            Log::warning('Brand lead: no service matched, order created without a line item.', [
                'lead_id' => $lead->id,
                'service' => $serviceName,
            ]);
        }

        $orderPayload = [
            'lead_id' => $lead->id,
            'customer_id' => $lead?->customer?->id,
            'brand_id' => $lead->brand_id,
            'company_id' => $lead->company_id,
            'currency_id' => $currencyId,
            'account_id' => $accountId,
            'is_direct_invoice' => $isDirectAccount,
            'payment_type_id' => $paymentTypeId,
            'service_plan_id' => $payload['service_plan_id'],
            'address' => $lead->address,
            'city' => $payload['city'] ?? null,
            'state' => $payload['state'] ?? null,
            'zip' => $payload['zip'] ?? null,
            'state_fee' => $payload['govt_fee'],
            'amount' => $total,
            'sale_type' => 'front-sale',
            'note' => $payload['description'] ?? null,
            'invoices' => [
                [
                    'amount' => $total ?? 0,
                    'description' => $invoiceDescription,
                    'expires_at' => now()->addDays(7),
                ],
            ],
        ];

        // Same contract as the CRM's own lead -> order flow (OrderRequest):
        // the order carries a registered service line and the invoice may not
        // exceed the order amount — so the line is priced at the full total
        // (plan + government fee), which the invoice description itemises.
        // Only send `services` when it resolved: OrderRepository::updateModel
        // recomputes the amount from this array, so an empty one would zero it.
        if ($serviceId) {
            $orderPayload['services'] = [
                [
                    'id' => $serviceId,
                    'price' => $payload['price'],
                    'billing_cycle' => 'one-time',
                ],
            ];
        }

        // Same idempotency rule as the lead: revisiting the plan step must not
        // pile up orders/invoices — reuse the lead's open (unpaid) order.
        $openOrder = Order::where('lead_id', $lead->id)
            ->where('status', OrderStatusEnum::UNPAID->value)
            ->latest('id')
            ->first();

        Log::info('Open Exist Unpaid Order: '. json_encode($openOrder));
        Log::info('Pay Load: '. json_encode($orderPayload));
        return $openOrder
            ? $this->orderRepository->updateModel($openOrder, $orderPayload)
            : $this->orderRepository->storeModel($orderPayload);
    }
}
