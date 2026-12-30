<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrandCategoryRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\BrandCategory;
use App\Repositories\Contracts\BrandCategoryRepositoryContract;
use Exception;
use Throwable;

class BrandCategoryController extends Controller
{
    public function __construct(
        protected BrandCategoryRepositoryContract $repo,
        protected string $model = 'BrandCategory'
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
    public function store(BrandCategoryRequest $request)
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
    public function show(BrandCategory $brandCategory)
    {
        $response = $this->repo->showModel($brandCategory);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BrandCategoryRequest $request, BrandCategory $brandCategory)
    {
        $payload = $request->validated();
        
        try {
            $response = $this->repo->updateModel($brandCategory, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BrandCategory $brandCategory)
    {
        try {
            $response = $this->repo->softDeleteModel($brandCategory);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(BrandCategory $brandCategory)
    {
        try {
            $response = $this->repo->restoreModel($brandCategory);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(BrandCategory $brandCategory)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($brandCategory);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}