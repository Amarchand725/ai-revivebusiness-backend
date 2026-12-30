<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\AllEquipmentRequest;
use App\Http\Requests\EquipmentRequest;
use App\Http\Requests\EquipmentStatusRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Http\Requests\MerchantEquipmentRequest;
use App\Models\Equipment;
use App\Repositories\Contracts\EquipmentRepositoryContract;
use Exception;

class EquipmentController extends Controller
{
    public function __construct(
        protected EquipmentRepositoryContract $repo,
        protected string $model = 'Equipment'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        if ($request->has('status')) {
            $validated['filters'] = $validated['filters'] ?? [];
            $validated['filters']['status'] = $request->input('status');
        }

        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EquipmentRequest $request)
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
    public function show(Equipment $equipment)
    {
        $response = $this->repo->showModel($equipment, ['trackingStatus', 'activationStatus',
            'dba', 'author', 'equipmentType', 'manufacturer', 'equipmentModel', 'equipmentLastLog.status', 'equipmentLogs.status'
        ]);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EquipmentRequest $request, Equipment $equipment)
    {
        $payload = $request->validated();
        
        try {
            $response = $this->repo->updateModel($equipment, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Equipment $equipment)
    {
        try {
            $response = $this->repo->softDeleteModel($equipment);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Equipment $equipment)
    {
        try {
            $response = $this->repo->restoreModel($equipment);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Fetch equipment logs.
     */
    public function equipmentLogs(Equipment $equipment)
    {
        try {
            $equipment->load('equipmentLogs.author', 'equipmentLogs.status','equipmentLastLog.status');
            $response = $this->repo->showModel($equipment);
            return successResponse($response, trans('generic.show', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function status(EquipmentStatusRequest $request, Equipment $equipment){
        $payload = $request->validated();
        
        try {
            $response = $this->repo->storeStatus($equipment, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function merchantEquipments(MerchantEquipmentRequest $request, Equipment $equipment){
        $payload = $request->validated();
        try {
            $response = $this->repo->fetchMerchantEquipment($equipment, $payload);
            return $response instanceof \Illuminate\Http\Resources\Json\ResourceCollection
                ? $response
                : successResponse($response, trans('generic.index', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
    
    public function allEquipments(AllEquipmentRequest $request, Equipment $equipment){
        $payload = $request->validated();
        try {
            $response = $this->repo->fetchMerchantEquipment($equipment, $payload);
            return $response instanceof \Illuminate\Http\Resources\Json\ResourceCollection
                ? $response
                : successResponse($response, trans('generic.index', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}