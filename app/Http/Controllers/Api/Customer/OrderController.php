<?php

namespace App\Http\Controllers\Api\Customer;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryContract;
use Auth;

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
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        $response = $this->repo->showModel($order, ['status', 'author']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}
