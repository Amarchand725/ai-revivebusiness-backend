<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\ExportCSVTrait;
use App\Http\Requests\AgentCallReportRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Models\AgentCallReport;
use App\Repositories\Contracts\AgentCallReportRepositoryContract;
use Illuminate\Http\Request;
use Throwable;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\AgentCallReportImport;
use Illuminate\Support\Facades\Response;

class AgentCallReportController extends Controller
{
    use ExportCSVTrait;
    
    public function __construct(
        protected AgentCallReportRepositoryContract $repo,
        protected string $model = 'AgentCallReport'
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
    public function store(AgentCallReportRequest $request)
    {
        $payload = $request->validated();
        
        try {
            // Add current user if needed
            $payload['user_id'] = auth()->id();
            
            $response = $this->repo->storeModel($payload);
            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(AgentCallReport $agentCallReport)
    {
        $response = $this->repo->showModel($agentCallReport, ['agent', 'assignedNumber']);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AgentCallReportRequest $request, AgentCallReport $agentCallReport)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($agentCallReport, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AgentCallReport $agentCallReport)
    {
        try {
            $response = $this->repo->softDeleteModel($agentCallReport);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(AgentCallReport $agentCallReport)
    {
        try {
            $response = $this->repo->restoreModel($agentCallReport);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(AgentCallReport $agentCallReport)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($agentCallReport);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Import agent call data from csv or excel sheet.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls',
        ]);

        try {
            Excel::import(new AgentCallReportImport, $request->file('file'));

            return response()->json([
                'status' => true,
                'message' => 'Data imported successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Import failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download sample Excel for leads
     */
    public function sampleFile()
    {   
        $file = public_path('sample_files/agent_call_report_sample.xlsx');
        
        if (file_exists($file)) {
            return Response::download($file, 'agent_call_report_sample.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ]);
        }
    }
}