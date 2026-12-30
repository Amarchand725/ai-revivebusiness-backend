<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\CallRecordRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\CallRecord;
use App\Repositories\Contracts\CallRecordRepositoryContract;
use Exception;

class CallRecordController extends Controller
{
    public function __construct(
        protected CallRecordRepositoryContract $repo,
        protected string $model = 'CallRecord'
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
    public function store(CallRecordRequest $request)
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
    public function show(CallRecord $callrecord)
    {
        // `author` is not rendered on the recording view/edit screens.
        $response = $this->repo->showModel($callrecord, ['status', 'lead.assignees', 'recordings']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CallRecordRequest $request, CallRecord $callrecord)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($callrecord, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CallRecord $callrecord)
    {
        try {
            $response = $this->repo->softDeleteModel($callrecord);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(CallRecord $callrecord)
    {
        try {
            $response = $this->repo->restoreModel($callrecord);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(CallRecord $callrecord)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($callrecord);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}