<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Enum\InvoiceStatusEnum;
use App\Enum\PaymentStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Requests\UpdatePaymentStatusRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryContract;
use Exception;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentRepositoryContract $repo,
        protected string $model = 'Payment'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PaymentRequest $request)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->storeModel($payload);
            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Payment $payment)
    {
        $response = $this->repo->showModel($payment, ['invoice.order.lead', 'paymentType', 'paymentGateway']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PaymentRequest $request, Payment $payment)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($payment, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Payment $payment)
    {
        try {
            $response = $this->repo->softDeleteModel($payment);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
    
    /**
     * Update payment status manual.
     */
    public function updateStatus(UpdatePaymentStatusRequest $request, Payment $payment){
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $payment, $payload) {
                $status = PaymentStatusEnum::from($payload['status']);
                $payload['type'] = match ($status) {
                    PaymentStatusEnum::PAID,
                    PaymentStatusEnum::PARTIAL => TransactionTypeEnum::CREDIT->value,

                    PaymentStatusEnum::REFUNDED,
                    PaymentStatusEnum::CHARGEBACK => TransactionTypeEnum::DEBIT->value,

                    default => null,
                };
                
                $response = $this->repo->updateStatus($payment, $payload);
            });

            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}