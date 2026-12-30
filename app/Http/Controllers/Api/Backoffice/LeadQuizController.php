<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\LeadQuizRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\LeadQuiz;
use App\Repositories\Contracts\LeadQuizRepositoryContract;
use Exception;

class LeadQuizController extends Controller
{
    public function __construct(
        protected LeadQuizRepositoryContract $repo,
        protected string $model = 'LeadQuiz'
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
    public function store(LeadQuizRequest $request)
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
    public function show(LeadQuiz $leadQuiz)
    {
        $response = $this->repo->showModel($leadQuiz, ['author', 'status']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LeadQuizRequest $request, LeadQuiz $leadQuiz)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($leadQuiz, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LeadQuiz $leadQuiz)
    {
        try {
            $response = $this->repo->softDeleteModel($leadQuiz);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(LeadQuiz $leadQuiz)
    {
        try {
            $response = $this->repo->restoreModel($leadQuiz);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(LeadQuiz $leadQuiz)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($leadQuiz);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}