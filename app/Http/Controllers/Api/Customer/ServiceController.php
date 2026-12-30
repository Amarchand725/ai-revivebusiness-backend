<?php

namespace App\Http\Controllers\Api\Customer;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Service;
use App\Repositories\Contracts\ServiceRepositoryContract;

class ServiceController extends Controller
{
    public function __construct(
        protected ServiceRepositoryContract $repo,
        protected string $model = 'Service'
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
    public function show(Service $service)
    {
        $response = $this->repo->showModel($service, ['status', 'serviceCategory', 'serviceForm.sections', 'requirements', 'relatedServices', 'author']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}