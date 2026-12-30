<?php 

namespace App\Http\Middleware;

use Closure;
use App\Services\RecordAccessService;

class CheckRecordAccess
{
    public function handle($request, Closure $next, $module)
    {
        $service = app(RecordAccessService::class);
        
        // Try common route parameter names
        $record = $request->route('uuid') 
                ?? $request->route($module) 
                ?? null;

        $recordId = null;
        
        // If the route parameter is a model instance, get the uuid
        if (is_object($record)) {
            $recordId = $record->uuid;
        } else {
            $recordId = $record; // raw string or int
        }

        // Collection routes have no single model binding. Bulk mutations still
        // need every submitted record checked; ordinary list/create actions are
        // scoped by their repositories or validated in their controllers.
        if (!$recordId) {
            $ids = $request->input('ids', []);
            if (!$request->isMethodSafe() && is_array($ids) && $ids !== []) {
                foreach (array_unique($ids) as $id) {
                    if (!$service->canAccess($request->user(), $module, $id)) {
                        return response()->json([
                            'success' => false,
                            'status_code' => 403,
                            'message' => 'Unauthorized access to one or more records',
                        ], 403);
                    }
                }
            }

            return $next($request);
        }

        $user = $request->user();
        
        if (!$service->canAccess($user, $module, $recordId)) {
            return response()->json([
                'success' => false,
                "status_code" => 403,
                'message' => 'Unauthorized access to this record'
            ], 403);
        }

        return $next($request);
    }
}
