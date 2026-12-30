<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\PaymentError;
use App\Repositories\Contracts\PaymentErrorRepositoryContract;

class PaymentErrorController extends Controller
{
    public function __construct(
        protected PaymentErrorRepositoryContract $repo,
        protected string $model = 'PaymentError'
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
    public function show(PaymentError $paymentError)
    {
        $response = $this->repo->showModel($paymentError, ['invoice.order.lead']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}