<?php

namespace App\Http\Controllers\Api\Backoffice;

use Exception;
use App\Models\Lead;
use App\DTOs\RequestParams;
use App\Http\Requests\LeadRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Traits\ExportCSVTrait;
use App\Http\Requests\LeadAssignUserRequest;
use App\Http\Requests\UpdateStatusAndMeetingRequest;
use App\Repositories\Contracts\LeadRepositoryContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;
use App\Services\LeadImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Attachment;
use App\Services\RecordAccessService;

class LeadController extends Controller
{
    use ExportCSVTrait;

    protected LeadImportService $importService;
    protected string $model;

    public function __construct(
        protected LeadRepositoryContract $repo,
        LeadImportService $importService
    ) {
        $this->importService = $importService;
        $this->model = 'Lead'; // set default value here
    }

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
    public function store(LeadRequest $request)
    {
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $payload) {
                $userTeam = Auth::user()->teams()->first();
                if ($userTeam) {
                    $payload['team_id'] = $userTeam->id;
                }
                
                $response = $this->repo->storeModel($payload);
            });

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Lead $lead)
    {
        $response = $this->repo->showModel($lead, ['source','brand', 'company', 'country', 'attachments', 'dba', 'lastStatusLog', 'statusLogs', 'assignees', 'meetings', 'author', 'tasks.status', 'tasks.responsible', 'tasks.service', 'tasks.parent']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LeadRequest $request, Lead $lead)
    {
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $payload, $lead) {
                $response = $this->repo->updateModel($lead, $payload);
            });
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lead $lead)
    {
        try {
            $response = $this->repo->softDeleteModel($lead);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Lead $lead)
    {
        try {
            $response = $this->repo->restoreModel($lead);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(Lead $lead)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($lead);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Get export columns for User model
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
            'description' => 'Description',
            'created_at' => 'Created Date',
            'updated_at' => 'Updated Date',
        ];
    }

    public function updateStatus(UpdateStatusAndMeetingRequest $request, Lead $lead){
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $lead, $payload) {
                $response = $this->repo->updateStatus($lead, $payload);
            });

            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

     /**
     * Assign user(s) to a lead
     */
    public function assignUser(LeadAssignUserRequest $request, Lead $lead)
    {
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $lead, $payload) {
                $lastLog = $lead->lastStatusLog;
                
                // Attach or update existing pivot (so same user isn’t duplicated)
                // $lead->assignees()->syncWithoutDetaching($payload['users']);
                $lead->assignees()->sync($payload['users']);
                
                $logStatuses['status_id'] = $lastLog->status_id;
                // $logStatuses['assignee_id'] = $payload['user_id'];
                $logStatuses['model_id'] = $lead->id;
                $logStatuses['model_type'] = $lead->getMorphClass();

                $leadLog = $lead->statusLogs()->create($logStatuses);

                $assignees = collect($payload['users'])
                    ->map(fn($user) => [
                        'assignee_id' => is_array($user) ? $user['id'] : $user,
                    ])
                    ->toArray();
                
                $leadLog->leadAssignees()->createMany($assignees);

                // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
                $assignees = $lead->assignees; // belongsTo
                if ($assignees && $assignees->count()) {
                    foreach ($assignees as $user) {
                        $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $lead->uuid;
                        $lead->notifyUser(
                            $user,
                            'New Lead Assigned',
                            "Lead '{$lead->name}' has been assigned to you.",
                            $link,
                            'lead_assigned'
                        );

                        // OneSignal push
                        if ($user->onesignal_player_id) {
                            sendOneSignal(
                                $user->onesignal_player_id,
                                'New Lead Assigned',
                                "Lead '{$lead->name}' has been assigned to you.",
                                $link
                            );
                        }
                    }
                }

                $response = $lead;
            });
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display a listing of assigned users resource.
     */
    public function assignUsers(Lead $lead){
        $response = $this->repo->showModel($lead, [
            'statusLogs.status',
            'statusLogs.leadAssignees.assignee.roles',
        ]);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Download lead attachments.
     */
    public function download(Request $request){
        $url = $request->path; 

        if (!$url) {
            return response()->json(['message' => 'No file URL provided'], 400);
        }

        $filePath = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $attachment = Attachment::where('path', $filePath)
            ->where('model_type', (new Lead())->getMorphClass())
            ->firstOrFail();

        abort_unless(app(RecordAccessService::class)->canAccess(
            $request->user(),
            'lead',
            $attachment->model->uuid
        ), 403);

        $disk = $attachment->disk ?? 's3';
        if (!Storage::disk($disk)->exists($attachment->path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::disk($disk)->download($attachment->path);
    }

     /**
     * Upload Excel and import leads
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        try {
            $this->importService->import($request->file('file'));

            return successResponse([], trans('generic.store', ['model' => $this->model]));
        } catch (\Throwable $e) {
            Log::error('Import failed', [
                'error' => $e->getMessage(),
            ]);

            throw new Exception('Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Download sample Excel for leads
     */
    public function sampleFile()
    {   
        return $this->importService->downloadSample();
    }
}