<?php

namespace App\Http\Controllers\Api\Backoffice;

use Exception;
use App\Models\Role;
use App\Models\User;
use App\DTOs\RequestParams;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\PermissionRequest;
use App\Services\PermissionCacheService;
use App\Http\Requests\UserStatusRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Http\Controllers\Traits\ExportCSVTrait;
use App\Http\Requests\Frontoffice\UserRegisterRequest;
use App\Models\Status;
use App\Repositories\Contracts\UserRepositoryContract;

class UserController extends Controller
{
    use ExportCSVTrait;
    public function __construct(
        private readonly UserRepositoryContract $repo,
        private string $model = "User"
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        // No need to specify relations as they're defined in the repository
        // $params = RequestParams::fromValidatedRequest($request->validated());

        $validated = $request->validated();
        if ($request->has('role')) {
            $validated['filters'] = $validated['filters'] ?? [];
            $validated['filters']['role'] = $request->input('role');
        }

        $params = RequestParams::fromValidatedRequest($validated);

        $response = $this->repo->getAll($params);
        return successResponse($response,  trans('generic.index', ['model' => $this->model]), paginate: $params->paginate);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserRegisterRequest $request)
    {
        $payload = $request->validated();

        try {
            $response = null;
            DB::transaction(function () use ($request, &$response, $payload) {
                if(!empty($request->input('flag')) && $request->input('flag')=='lead_customer'){
                    $payload['username'] = fake()->username();
                    $payload['role'] = 'Customer';
                    $payload['status_id'] = Status::where('model', 'User')->where('name', 'active')->value('id');
                }

                $response = $this->repo->storeModel($payload);
            });
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }

        return successResponse($response, trans('generic.store', ['model' => $this->model]));
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $user->load('avatar', 'status', 'assignedNumbers', 'teams', 'applications', 'roles', 'permissions');
        $response = $this->repo->showModel($user);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserRegisterRequest $request, User $user)
    {
        $payload = $request->validated();

        try {
            $response = null;
            DB::transaction(function () use (&$response, $user, $payload) {
                $response = $this->repo->updateModel($user, $payload);
            });
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }

        return successResponse($response, trans('generic.update', ['model' => $this->model]));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        try {
            $response = $this->repo->softDeleteModel($user);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }


    public function syncDirectPermissions(PermissionRequest  $request, User $user)
    {
        $payload = $request->validated();

        try {
            $user->syncPermissions($payload['permissions']);
            app(PermissionCacheService::class)->forgetUser($user);
            return successResponse(null, trans('user.sync-direct-permission', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(User $user)
    {
        try {
            $response = $this->repo->restoreModel($user);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(User $user)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($user);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function bulkDestroy(Request $request){
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|string|uuid',
        ]);
        try{
            $this->repo->bulkDeleteModel($request->ids);
            return successResponse(null, trans('generic.bulk_destroy', ['model' => $this->model]));
        }catch(Exception $e){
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
            'name' => 'First Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'gender' => 'Gender',
            'dob' => 'DOB',
            'created_at' => 'Created Date',
            'updated_at' => 'Updated Date',
            // Add relation columns with dot notation if needed
            // 'roles.name' => 'Role',
        ];
    }

    public function status(UserStatusRequest $request, User $user){
        $payload = $request->validated();

        $user->toFill($payload);
        $user->save();

        return successResponse($user, trans('generic.update', ['model' => $this->model]));
    }

    public function getUsersByRole(Request $request){
        if ($request->filled('roles')) {
            // Expecting roles as array: roles[] = closer, roles[] = lead gen
            $roleInputs = $request->roles;

            // Convert IDs to names if needed
            $roleNames = Role::whereIn('id', $roleInputs)
                ->orWhereIn('name', $roleInputs)
                ->pluck('name')
                ->toArray();

            if (empty($roleNames)) {
                return response()->json([
                    'message' => 'No valid roles found',
                ], 404);
            }

            // Fetch users having ANY of these roles
            $response = User::whereDoesntHave('teams')->role($roleNames)
                ->with('roles')
                ->get();
        } else {
            $auth = auth()->user();

            // Single role from query param
            $roleParam = $request->query('role');

            if (!$roleParam) {
                return response()->json([
                    'message' => 'Role parameter is required',
                ], 422);
            }

            $roleName = Role::where('id', $roleParam)
                ->orWhere('name', $roleParam)
                ->value('name');

            if (!$roleName) {
                return response()->json([
                    'message' => 'Role not found',
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | If Admin → Get all users by role
            |--------------------------------------------------------------------------
            */
            if ($auth->hasRole('Admin')) {

                $response = User::role($roleName)
                    ->with('roles')
                    ->get();
            }

            /*
            |--------------------------------------------------------------------------
            | If Lead Generator → Only His Team Users
            |--------------------------------------------------------------------------
            */
            elseif ($auth->can('lead-create')) {
                // Get logged-in user's team IDs
                $teamIds = $auth->teams()->pluck('teams.id');
                $response = User::role($roleName)
                    ->whereHas('teams', function ($q) use ($teamIds) {
                        $q->whereIn('teams.id', $teamIds);
                    })
                    ->with('roles')
                    ->get();
            }

            /*
            |--------------------------------------------------------------------------
            | Other roles → Forbidden
            |--------------------------------------------------------------------------
            */
            else {
                return response()->json([
                    'message' => 'Unauthorized',
                ], 403);
            }
        }

        return successResponse($response, trans('generic.index', ['model' => $this->model]));
    }

    public function impersonate(User $user)
    {
        $admin = auth()->user();

        if (!$admin->canImpersonate()) {
            return errorResponse('Unauthorized', 403);
        }

        cache()->put('impersonate_'.$user->id, $admin->id);

        // create impersonation token with admin id
        $token = $user->createToken(
            'user-token'
        )->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
            'impersonating' => true
        ]);
    }

    public function leaveImpersonation()
    {
        $impersonatedUser = auth()->user();
        $adminId = cache()->get('impersonate_' . $impersonatedUser->id);

        if (!$adminId) {
            return errorResponse('No active impersonation session found.', 403);
        }

        cache()->forget('impersonate_' . $impersonatedUser->id);

        $admin = User::findOrFail($adminId);

        // restore admin token
        $adminToken = $admin->createToken('user-token')->plainTextToken;

        return response()->json([
            'token' => $adminToken,
            'user' => $admin,
            'impersonating' => false
        ]);
    }
}
