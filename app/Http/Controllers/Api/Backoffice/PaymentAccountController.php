<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentAccountRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\PaymentAccount;
use App\Repositories\Contracts\PaymentAccountRepositoryContract;
use Exception;

class PaymentAccountController extends Controller
{
    public function __construct(
        protected PaymentAccountRepositoryContract $repo,
        protected string $model = 'PaymentAccount'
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
    public function store(PaymentAccountRequest $request)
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
    public function show(PaymentAccount $paymentAccount)
    {
        $response = $this->repo->showModel($paymentAccount,['paymentGateway' , 'paymentType']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PaymentAccountRequest $request, PaymentAccount $paymentAccount)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($paymentAccount, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentAccount $paymentAccount)
    {
        try {
            $response = $this->repo->softDeleteModel($paymentAccount);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}
