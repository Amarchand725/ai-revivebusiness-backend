<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IssueRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Http\Requests\IssueAssignUserRequest;
use App\Http\Requests\UpdateIssueStatusRequest;
use App\Models\Issue;
use App\Repositories\Contracts\IssueRepositoryContract;
use Exception;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Traits\ExportCSVTrait;

class IssueController extends Controller
{
    use ExportCSVTrait;

    public function __construct(
        protected IssueRepositoryContract $repo,
        protected string $model = 'Issue'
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
    public function store(IssueRequest $request)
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
    public function show(Issue $issue)
    {
        $response = $this->repo->showModel($issue, ['author', 'lastIssueLog', 'issueLogs']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(IssueRequest $request, Issue $issue)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($issue, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Issue $issue)
    {
        try {
            $response = $this->repo->softDeleteModel($issue);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Issue $issue)
    {
        try {
            $response = $this->repo->restoreModel($issue);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(Issue $issue)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($issue);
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
            'title' => 'Title',
            'description' => 'Description',
            'model_type' => 'Model Type',
            'created_at' => 'Created Date',
            'updated_at' => 'Updated Date',
        ];
    }

    /**
     * Update issue status and add note
     */
    public function updateStatus(UpdateIssueStatusRequest $request, Issue $issue){
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $issue, $payload) {
                $response = $this->repo->updateStatus($issue, $payload);
            });

            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Assign user(s) to a lead
     */
    public function assignUser(IssueAssignUserRequest $request, Issue $issue)
    {
        $payload = $request->validated();
        
        try {
            $response = null;
            DB::transaction(function () use (&$response, $issue, $payload) {
                $payload['status_id'] = $issue->status_id;

                $log = $issue->issueLogs()->make(); 
                $log->toFill($payload); 
                $log->save();

                $assignee = $issue->lastIssueLog->assignee ?? null;

                // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
                if (!empty($assignee) && $payload['assignee_id']) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/issues/' . $issue->uuid;
                    $issue->notifyUser(
                    $assignee,
                    'New Issue Assigned',
                    "New issue '{$issue->title}' has been assigned to you.",
                    $link,
                    'issue_assigned'
                    );
                }

                $response = $issue;
            });
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display a listing of assigned users resource.
     */
    public function assignUsers(Issue $issue){
        $response = $this->repo->showModel($issue, ['issueLogs']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}