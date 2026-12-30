<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentTypeRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\PaymentType;
use App\Repositories\Contracts\PaymentTypeRepositoryContract;
use Exception;
use Throwable;

class PaymentTypeController extends Controller
{
    public function __construct(
        protected PaymentTypeRepositoryContract $repo,
        protected string $model = 'PaymentType'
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
    public function store(PaymentTypeRequest $request)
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
    public function show(PaymentType $paymentType)
    {
        $response = $this->repo->showModel($paymentType);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PaymentTypeRequest $request, PaymentType $paymentType)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($paymentType, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentType $paymentType)
    {
        try {
            $response = $this->repo->softDeleteModel($paymentType);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(PaymentType $paymentType)
    {
        try {
            $response = $this->repo->restoreModel($paymentType);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(PaymentType $paymentType)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($paymentType);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}