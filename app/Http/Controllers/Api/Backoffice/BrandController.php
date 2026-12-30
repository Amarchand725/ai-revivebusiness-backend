<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\ExportCSVTrait;
use App\Http\Requests\BrandRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Brand;
use App\Repositories\Contracts\BrandRepositoryContract;
use Throwable;

class BrandController extends Controller
{
    use ExportCSVTrait;

    public function __construct(
        protected BrandRepositoryContract $repo,
        protected string $model = 'Brand'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        if ($request->has('status')) {
            $validated['filters'] = $validated['filters'] ?? [];
            $validated['filters']['status'] = $request->input('status');
        }

        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BrandRequest $request)
    {
        $payload = $request->validated();

        try {
            $response = $this->repo->storeModel($payload);
            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Brand $brand)
    {
        // `author` is not rendered on the brand view/edit screens.
        $response = $this->repo->showModel($brand, ['brandCategory', 'paymentAccounts']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BrandRequest $request, Brand $brand)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($brand, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Brand $brand)
    {
        try {
            $response = $this->repo->softDeleteModel($brand);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Brand $brand)
    {
        try {
            $response = $this->repo->restoreModel($brand);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(Brand $brand)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($brand);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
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
            'created_at' => 'Created Date',
            'updated_at' => 'Updated Date',
        ];
    }
}
