<?php

namespace App\Http\Controllers\Api\Customer;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMethodRequest;
use App\Models\Country;
use App\Models\State;
use App\Repositories\Contracts\CountryRepositoryContract;

class CountryController extends Controller
{
    public function __construct(
        protected CountryRepositoryContract $repo,
        protected string $model = 'Country'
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
    public function show(Country $Country)
    {
        $response = $this->repo->showModel($Country);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    public function countryStates(Country $country){
        $response = State::where('country_id', $country->id)->get();
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }
}
