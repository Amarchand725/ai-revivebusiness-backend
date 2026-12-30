<?php

namespace App\Http\Controllers\Api\Customer;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\State;
use App\Repositories\Contracts\StateRepositoryContract;

class StateController extends Controller
{
    public function __construct(
        protected StateRepositoryContract $repo,
        protected string $model = 'State'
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
    public function show(State $State)
    {
        $response = $this->repo->showModel($State);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}