<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceForm;
use App\Repositories\Contracts\ServiceFormRepositoryContract;

class ServiceFormController extends Controller
{
    public function __construct(
        protected ServiceFormRepositoryContract $repo,
        protected string $model = 'ServiceForm'
    ) {}

    
    /**
     * Display the specified resource.
     */
    public function show(ServiceForm $serviceForm)
    {
        $response = $this->repo->showModel($serviceForm, ['service.requirements', 'sections.fields.options']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}