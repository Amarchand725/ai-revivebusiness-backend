<?php

namespace App\Http\Controllers\Api\Customer;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\ServiceStatePrice;
use App\Repositories\Contracts\ServiceStatePriceRepositoryContract;
use Illuminate\Support\Facades\Log;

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
     * Display the specified resource.
     */
    public function show(ServiceStatePrice $ServiceStatePrice)
    {
        $response = $this->repo->showModel($ServiceStatePrice, ['status', 'author']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}
