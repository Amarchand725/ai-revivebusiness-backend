<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Enum\OrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryContract;
use Exception;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepositoryContract $repo,
        protected string $model = 'Order'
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
     * Store a newly created resource in storage, along with its first
     * invoice (amount defaults to the full order amount when not given).
     */
    public function store(OrderRequest $request)
    {
        $payload = $request->validated();

        try {
            $response = DB::transaction(fn () => $this->repo->storeModel($payload));

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (\Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        // author / company / customer are not rendered by any consumer of this endpoint.
        // `invoices.company` stays — InvoiceResource builds payment_url from the company.
        $response = $this->repo->showModel($order, [
            'lead', 'brand', 'currency',
            'account', 'paymentType', 'orderServices.service', 'subscriptions.service', 'invoices.company',
        ]);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage. Only allowed while the order
     * is still unpaid (no payment received yet).
     */
    public function update(OrderRequest $request, Order $order)
    {
        if ($order->status !== OrderStatusEnum::UNPAID->value) {
            return errorResponse('Order can only be updated while it is unpaid.', 422);
        }

        $payload = $request->validated();
        try {
            $response = DB::transaction(fn () => $this->repo->updateModel($order, $payload));
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        try {
            $response = $this->repo->softDeleteModel($order);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Order $order)
    {
        try {
            $response = $this->repo->restoreModel($order);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(Order $order)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($order);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}
