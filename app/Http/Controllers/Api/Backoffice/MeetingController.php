<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\MeetingRequest;
use App\Http\Requests\UpdateMeetingStatusRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Meeting;
use App\Repositories\Contracts\MeetingRepositoryContract;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MeetingController extends Controller
{
    public function __construct(
        protected MeetingRepositoryContract $repo,
        protected string $model = 'Meeting'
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
    public function store(MeetingRequest $request)
    {
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $payload) {
                $response = $this->repo->storeModel($payload);
            });

            // 🔥 After transaction commit → Try Google Sync
            if(!empty($response) && $response->attendees()->first()){
                handleGoogleBooking($response, $payload);
            }

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function regenerateGoogleEvent(Meeting $meeting)
    {
        // Optional: Only allow regenerate if failed
        if ($meeting->google_sync_status === 'success') {
            return errorResponse('Google event already generated.', 422);
        }

        $payload = [];
        $payload['start_date_time'] = $meeting->start_date_time;
        $payload['description'] = $meeting->description;
        
        if(!empty($meeting) && $meeting->attendees()->first()){
            handleGoogleBooking($meeting, $payload);
        }

        return successResponse($meeting, trans('generic.regenerate', ['model' => $this->model]));
    }

    /**
     * Display the specified resource.
     */
    public function show(Meeting $meeting)
    {
        $response = $this->repo->showModel($meeting, ['status', 'lead', 'attendees', 'statusLogs']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MeetingRequest $request, Meeting $meeting)
    {
        $payload = $request->validated();
        try {
            $response = null;
            DB::transaction(function () use (&$response, $meeting, $payload) {
                $response = $this->repo->updateModel($meeting, $payload);
            });
            
            if(
                $meeting['start_date_time'] !== $payload['start_date_time'] || 
                empty($meeting['google_event_url']) && 
                !empty($response) && 
                $response->attendees()->first()
            ){
                handleGoogleBooking($response, $payload);
            }
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Meeting $meeting)
    {
        try {
            $response = $this->repo->softDeleteModel($meeting);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function updateStatus(UpdateMeetingStatusRequest $request, Meeting $meeting){
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $meeting, $payload) {
                $response = $this->repo->updateStatus($meeting, $payload);
            });

            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}