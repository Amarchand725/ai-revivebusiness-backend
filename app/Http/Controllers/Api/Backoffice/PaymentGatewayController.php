<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentGatewayRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\PaymentGateway;
use App\Repositories\Contracts\PaymentGatewayRepositoryContract;
use App\Http\Controllers\Traits\ExportCSVTrait;
use Exception;

class PaymentGatewayController extends Controller
{
    use ExportCSVTrait;

    public function __construct(
        protected PaymentGatewayRepositoryContract $repo,
        protected string $model = 'PaymentGateway'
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
    public function store(PaymentGatewayRequest $request)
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
    public function show(PaymentGateway $paymentGateway)
    {
        $response = $this->repo->showModel($paymentGateway);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PaymentGatewayRequest $request, PaymentGateway $paymentGateway)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($paymentGateway, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentGateway $paymentGateway)
    {
        try {
            $response = $this->repo->softDeleteModel($paymentGateway);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(PaymentGateway $paymentGateway)
    {
        try {
            $response = $this->repo->restoreModel($paymentGateway);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(PaymentGateway $paymentGateway)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($paymentGateway);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get export columns for User model
     *
     * @return array
     */
    protected function getExportColumns(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'meta' => 'Meta',
            'created_at' => 'Created Date',
            'updated_at' => 'Updated Date',
        ];
    }
}