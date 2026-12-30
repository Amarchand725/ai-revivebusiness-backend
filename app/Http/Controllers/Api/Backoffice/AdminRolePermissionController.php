<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use App\Services\PermissionCacheService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminRolePermissionController extends Controller
{
    public function __construct(protected PermissionCacheService $permissionCache) {}
    /**
     * Get all roles assigned to an admin
     */
    public function getAdminRoles(Admin $admin)
    {
        $roles = $admin->roles()->get();
        return successResponse($roles, 'Admin roles retrieved successfully');
    }

    /**
     * Get all direct permissions assigned to an admin
     */
    public function getAdminPermissions(Admin $admin)
    {
        $permissions = $admin->permissions()->get();
        return successResponse($permissions, 'Admin permissions retrieved successfully');
    }

    /**
     * Get all permissions an admin has (including those from roles)
     */
    public function getAdminAllPermissions(Admin $admin)
    {
        $permissions = $admin->getAllPermissions();
        return successResponse($permissions, 'All admin permissions retrieved successfully');
    }

    /**
     * Assign roles to an admin
     */
    public function assignRolesToAdmin(Request $request, Admin $admin)
    {
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => ['required', Rule::exists('roles', 'id')],
        ]);

        try {
            DB::transaction(function () use ($request, $admin) {
                $roles = Role::whereIn('id', $request->roles)->get();
                $admin->syncRoles($roles);
                $this->permissionCache->forgetUser($admin);
            });

            return successResponse(null, 'Roles assigned to admin successfully');
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Assign direct permissions to an admin
     */
    public function assignPermissionsToAdmin(Request $request, Admin $admin)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => ['required', Rule::exists('permissions', 'id')],
        ]);

        try {
            DB::transaction(function () use ($request, $admin) {
                $permissions = Permission::whereIn('id', $request->permissions)->get();
                $admin->syncPermissions($permissions);
                $this->permissionCache->forgetUser($admin);
            });

            return successResponse(null, 'Permissions assigned to admin successfully');
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove a role from an admin
     */
    public function removeRoleFromAdmin(Admin $admin, Role $role)
    {
        try {
            $admin->removeRole($role);
            $this->permissionCache->forgetUser($admin);
            return successResponse(null, 'Role removed from admin successfully');
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove a direct permission from an admin
     */
    public function removePermissionFromAdmin(Admin $admin, Permission $permission)
    {
        try {
            $admin->revokePermissionTo($permission);
            $this->permissionCache->forgetUser($admin);
            return successResponse(null, 'Permission removed from admin successfully');
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Check if an admin has a specific role
     */
    public function checkAdminHasRole(Request $request, Admin $admin)
    {
        $request->validate([
            'role' => 'required|string',
        ]);

        $hasRole = $admin->hasRole($request->role);
        return successResponse(['has_role' => $hasRole], 'Admin role check completed');
    }

    /**
     * Check if an admin has a specific permission
     */
    public function checkAdminHasPermission(Request $request, Admin $admin)
    {
        $request->validate([
            'permission' => 'required|string',
        ]);

        $hasPermission = $admin->hasPermissionTo($request->permission);
        return successResponse(['has_permission' => $hasPermission], 'Admin permission check completed');
    }
}
