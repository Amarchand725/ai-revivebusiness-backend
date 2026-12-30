<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceStatePriceRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\ServiceStatePrice;
use App\Repositories\Contracts\ServiceStatePriceRepositoryContract;
use Exception;

class ServiceStatePriceController extends Controller
{
    public function __construct(
        protected ServiceStatePriceRepositoryContract $repo,
        protected string $model = 'ServiceStatePrice'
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
    public function store(ServiceStatePriceRequest $request)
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
    public function show(ServiceStatePrice $serviceStatePrice)
    {
        $response = $this->repo->showModel($serviceStatePrice, ['author', 'service', 'state.country', 'servicePlan', 'currency']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ServiceStatePriceRequest $request, ServiceStatePrice $serviceStatePrice)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($serviceStatePrice, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ServiceStatePrice $serviceStatePrice)
    {
        try {
            $response = $this->repo->softDeleteModel($serviceStatePrice);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(ServiceStatePrice $serviceStatePrice)
    {
        try {
            $response = $this->repo->restoreModel($serviceStatePrice);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(ServiceStatePrice $serviceStatePrice)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($serviceStatePrice);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}
