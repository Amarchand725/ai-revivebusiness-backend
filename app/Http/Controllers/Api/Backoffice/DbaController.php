<?php

namespace App\Http\Controllers\Api\Backoffice;

use Exception;
use App\Models\Dba;
use App\Models\Status;
use App\DTOs\RequestParams;
use Illuminate\Http\Request;
use App\Http\Requests\DbaRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\DbaStatusRequest;
use App\Http\Requests\DbaReassignRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Http\Controllers\Traits\ExportCSVTrait;
use App\Http\Resources\EquipmentModelResource;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use App\Repositories\Contracts\DbaRepositoryContract;

class DbaController extends Controller
{
    use ExportCSVTrait;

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
        
        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        if ($request->has('status')) {
            $validated['filters'] = $validated['filters'] ?? [];
            $validated['filters']['status_id'] = Status::where('model', 'Dba')->where('name','like',"%{$request->input('status')}%")->value('id');
        }
        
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
            'merchant', 
            'bankAccount', 
            'dbaOwners',  
            'equipments.equipmentType', 
            'equipments.manufacturer',
            'equipments.equipmentModel',
            'attributes', 
            'state', 
            'attachments',
            'lead',
            'users',
            'lastStatusLog',
            'statusLogs',
        ], true, true);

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
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Dba $dba)
    {
        try {
            $response = $this->repo->softDeleteModel($dba);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Dba $dba)
    {
        try {
            $response = $this->repo->restoreModel($dba);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(Dba $dba)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($dba);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function bulkDestroy(Request $request){
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|string|uuid',
        ]);
        try{
            $this->repo->bulkDeleteModel($request->ids);
            return successResponse(null, trans('generic.bulk_destroy', ['model' => $this->model]));
        }catch(Exception $e){
            return errorResponse($e->getMessage(), 500);
        }
    }

    /* Get export columns for User model
     *
     * @return array
     */
    protected function getExportColumns(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'fax_phone' => 'Fax Phone',
            'address' => 'Address',
            'city' => 'City',
            'zip' => 'Zip',
            'created_at' => 'Created Date',
        ];
    }

    public function processStatus(DbaStatusRequest $request, Dba $dba){
        $payload = $request->validated();
        $dba->toFill($payload);
        $dba->save();

        $lastLog = $dba->lastStatusLog;

        // ✅ MANUAL DBA Logs
        if (!$lastLog || $lastLog->status_id != $payload['status_id']) {
            $logStatues['status_id'] = $payload['status_id'];
            $logStatues['assignee_id'] = $lastLog->assignee_id;
            $logStatues['model_id'] = $dba->id;
            $logStatues['model_type'] = $dba->getMorphClass();

            $dba->statusLogs()->create($logStatues);
        

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $assignees = $dba->users; // belongsTo
            if ($assignees && $assignees->count()) {
                foreach ($assignees as $user) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/dbas/' . $dba->uuid;
                    $dbaName = $dba->name ?? 'N/A';
                    $dba->notifyUser(
                        $user,
                        'DBA Process Status',
                        "DBA '{$dbaName}' status has been updated.",
                        $link,
                        'dba_process_status'
                    );
                }
            }
        }

        return successResponse($dba, trans('generic.update', ['model' => $this->model]));
    }

    public function status(Request $request, Dba $dba){
        $payload = $request->input('status');
        $dba->status = $payload;
        $dba->save();

        // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
        $assignees = $dba->users; // belongsTo
        if ($assignees && $assignees->count()) {
            $status = $payload==1?'Activated' :'De-activated';
            foreach ($assignees as $user) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/dbas/' . $dba->uuid;

                $dbaName = $dba->name ?? 'N/A';
                $dba->notifyUser(
                    $user,
                    'DBA Status',
                    "DBA '{$dbaName}' has been ".$status.'.',
                    $link,
                    'dba_status'
                );
            }
        }

        return successResponse($dba, trans('generic.update', ['model' => $this->model]));
    }

    public function reassign(DbaReassignRequest $request, Dba $dba){
        $payload = $request->validated();

        try {
            $lastLog = $dba->lastStatusLog;

            $dba->users()->detach();
            $dba->users()->attach($payload['user_id']);

            // ✅ MANUAL DBA Logs
            if (!$lastLog || $lastLog->assignee_id != $payload['user_id']) {
                $logStatues['status_id'] = $dba->lastStatusLog->status_id;
                $logStatues['assignee_id'] = $payload['user_id'];
                $logStatues['model_id'] = $dba->id;
                $logStatues['model_type'] = $dba->getMorphClass();

                $dba->statusLogs()->create($logStatues);
            }

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $assignees = $dba->users; // belongsTo
            if ($assignees && $assignees->count()) {
                foreach ($assignees as $user) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/dbas/' . $dba->uuid;
                    
                    $dbaName = $dba->name ?? 'N/A';
                    $dba->notifyUser(
                        $user,
                        'New DBA Assigned',
                        "DBA '{$dbaName}' has been assigned to you.",
                        $link,
                        'dba_assigned'
                    );
                }
            }

            return successResponse($dba, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function equipmentLogs($equipmentId)
    {
        try {
            $model = Equipment::where('uuid', $equipmentId)->first();
            $response = null;
            $message = 'Record not found';
            if(!empty($model)){
                // Load logs with optional relations if needed
                $model->load(['equipmentLogs' => function ($query) {
                    $query->with(['status', 'creator']); // optional: load status and user
                }]);

                // Wrap in a Resource if you have one for Equipment
                $response = EquipmentResource::make($model);   

                $message = 'Record found successfully.';
            }

            return successResponse($response, $message);
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}