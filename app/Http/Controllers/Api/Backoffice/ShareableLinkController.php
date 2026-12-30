<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Helpers\Encrypt;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShareableLinkRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\ShareableLink;
use App\Repositories\Contracts\ShareableLinkRepositoryContract;
use Exception;

class ShareableLinkController extends Controller
{
    public function __construct(
        protected ShareableLinkRepositoryContract $repo,
        protected string $model = 'ShareableLink'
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
    public function store(ShareableLinkRequest $request)
    {
        $payload = $request->validated();
        
        try {
            $password = random_int(10000, 99999);
            $payload['password'] = Encrypt::encrypt($password);
            $payload['expires_at'] = now()->addDays(3);
            
            $response = $this->repo->storeModel($payload);
            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(ShareableLink $shareableLink)
    {
        $response = $this->repo->showModel($shareableLink);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ShareableLinkRequest $request, ShareableLink $shareableLink)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($shareableLink, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ShareableLink $shareableLink)
    {
        try {
            $response = $this->repo->softDeleteModel($shareableLink);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(ShareableLink $shareableLink)
    {
        try {
            $response = $this->repo->restoreModel($shareableLink);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(ShareableLink $shareableLink)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($shareableLink);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }
}