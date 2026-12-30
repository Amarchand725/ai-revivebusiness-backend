<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\DTOs\RequestParams;
use App\Repositories\Contracts\ActivityLogRepositoryContract;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function __construct(
        protected ActivityLogRepositoryContract $repo,
        protected string $model = 'Activity'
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
     * Display the specified resource.
     */
    public function show(Activity $activity)
    {
        $response = $this->repo->showModel($activity, [
            'causer', 
            'subject', 
        ]);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}
