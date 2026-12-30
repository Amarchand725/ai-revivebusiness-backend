<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuickNoteRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\QuickNote;
use App\Repositories\Contracts\QuickNoteRepositoryContract;
use Exception;

class QuickNoteController extends Controller
{
    public function __construct(
        protected QuickNoteRepositoryContract $repo,
        protected string $model = 'QuickNote'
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
    public function store(QuickNoteRequest $request)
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
    public function show(QuickNote $quickNote)
    {
        $response = $this->repo->showModel($quickNote, ['author', 'attachments']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
    
    /**
     * Display the specified resource.
     */
    public function markAsCompleted(QuickNote $quickNote)
    {
        $response = $this->repo->markAsCompleted($quickNote->id);
        return successResponse($response, trans('generic.update', ['model' => $this->model]));
    }

    /**
     * Display the specified resource.
     */
    public function unmarkAsCompleted(QuickNote $quickNote)
    {
        $response = $this->repo->unmarkAsCompleted($quickNote->id);
        return successResponse($response, trans('generic.update', ['model' => $this->model]));
    }

    /**
     * Display the specified resource.
     */
    public function markAsPin(QuickNote $quickNote)
    {
        $response = $this->repo->markAsPin($quickNote->id);
        return successResponse($response, trans('generic.update', ['model' => $this->model]));
    }

    /**
     * Display the specified resource.
     */
    public function unmarkAsPin(QuickNote $quickNote)
    {
        $response = $this->repo->unmarkAsPin($quickNote->id);
        return successResponse($response, trans('generic.update', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(QuickNoteRequest $request, QuickNote $quickNote)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($quickNote, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(QuickNote $quickNote)
    {
        try {
            $response = $this->repo->softDeleteModel($quickNote);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(QuickNote $quickNote)
    {
        try {
            $response = $this->repo->restoreModel($quickNote);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(QuickNote $quickNote)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($quickNote);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}