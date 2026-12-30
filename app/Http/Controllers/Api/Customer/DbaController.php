<?php

namespace App\Http\Controllers\Api\Customer;

use Exception;
use App\Models\Dba;
use App\DTOs\RequestParams;
use App\Http\Requests\DbaRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Repositories\Contracts\DbaRepositoryContract;
use Illuminate\Support\Facades\Log;

class DbaController extends Controller
{
    public function __construct(
        protected DbaRepositoryContract $repo,
        protected string $model = 'Dba',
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
    public function store(DbaRequest $request)
    {
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $payload) {
                $response = $this->repo->storeModel($payload);
            });
            
            $warnings = $request->getWarnings();
            $json = successResponse($response, trans('generic.store', ['model' => $this->model]));

            if (!empty($warnings)) {
                $original = $json->getData(true);
                $original['warnings'] = $warnings; // 👈 add outside data
                return response()->json($original, $json->status());
            }

            return $json;
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Dba $dba)
    {
        $response = $this->repo->showModel($dba, [
                        'legalInformation', 
                        'author',
                        'merchant', 
                        'bankAccount', 
                        'dbaOwners',  
                        'equipments.equipmentType', 
                        'equipments.manufacturer',
                        'equipments.equipmentModel',
                        'attributes', 
                        'state', 
                        'attachments',
                        'lead.attachments',
                        'lead.offerServices',
                        'users',
                        'lastStatusLog',
                        'statusLogs',
                    ]);

        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DbaRequest $request, Dba $dba)
    {
        $payload = $request->validated();
        
        try {
            $response = $this->repo->updateModel($dba, $payload);
            $warnings = $request->getWarnings();
            $json = successResponse($response, trans('generic.update', ['model' => $this->model]));

            if (!empty($warnings)) {
                $original = $json->getData(true);
                $original['warnings'] = $warnings; // 👈 add outside data
                return response()->json($original, $json->status());
            }

            return $json;
        } catch (Exception $e) {
            // return errorResponse($e->getMessage(), 500);
            Log::error('DBA update failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return errorResponse($e->getMessage() ?: 'Internal Server Error', 500);
        }
    }
}