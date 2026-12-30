<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Models\ESignTemplate;
use App\Repositories\Contracts\ESignTemplateRepositoryContract;
use App\Http\Requests\IndexMethodRequest;

class ESignTemplateController extends Controller
{
    public function __construct(
        protected ESignTemplateRepositoryContract $repo,
        protected string $model = 'ESignTemplate',
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();
        
        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        $params = RequestParams::fromValidatedRequest($validated);
        
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Display the specified resource.
     */
    public function show(ESignTemplate $eSignTemplate)
    {
        $response = $this->repo->showModel($eSignTemplate, ['status', 'author'], true);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}
