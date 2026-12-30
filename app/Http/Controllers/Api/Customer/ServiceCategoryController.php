<?php

namespace App\Http\Controllers\Api\Customer;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\ServiceCategory;
use App\Repositories\Contracts\ServiceCategoryRepositoryContract;

class ServiceCategoryController extends Controller
{
    public function __construct(
        protected ServiceCategoryRepositoryContract $repo,
        protected string $model = 'ServiceCategory'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        $params = RequestParams::fromValidatedRequest($validated);
        
        $response = $this->repo->getAllWithRelations($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Display the specified resource.
     */
    public function show(ServiceCategory $serviceCategory)
    {
        $response = $this->repo->showModel($serviceCategory, ['status', 'services', 'author']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}