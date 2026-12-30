<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\ESignContractRequest;
use App\Http\Requests\ESignContractResendRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\ESignContract;
use App\Repositories\Contracts\ESignContractRepositoryContract;
use Illuminate\Support\Facades\DB;
use Throwable;

class ESignContractController extends Controller
{
    public function __construct(
        protected ESignContractRepositoryContract $repo,
        protected string $model = 'ESignContract'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();
        
        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        $params = RequestParams::fromValidatedRequest($validated);
        
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    public function store(ESignContractRequest $request)
    {
        $payload = $request->validated();
        
        try {
            $response = DB::transaction(function () use ($payload) {
                return $this->repo->storeModel($payload);
            });

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(ESignContract $eSignContract)
    {
        $response = $this->repo->showModel($eSignContract, ['lead', 'eSignTemplate', 'author', 'latestESignContractLog', 'eSignContractLogs'], true);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    public function reSendSignRequest(ESignContractResendRequest $request, ESignContract $eSignContract){
        $payload = $request->validated();
        
        try {
            $response = $this->repo->resendSignRequest($eSignContract, $payload);
            return successResponse($response, trans('generic.resend', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function generatePdfPreview(ESignContract $eSignContract){
        try {
            $response = $this->repo->pdfPreview($eSignContract);
            return successResponse($response, trans('generic.pdf', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}
