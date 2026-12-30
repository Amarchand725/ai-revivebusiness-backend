<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reads the roles out of the legacy database and puts their permission grants
 * back on this install: each legacy role is matched (or created) here, and every
 * permission it held over there is re-assigned.
 *
 *   php artisan db:seed --class=RestoreRolePermissionsFromLegacySeeder
 *
 * Additive by design — it never revokes. Permissions added since the cut-over
 * (order-*, customer-direct-login, …) are left alone, so this is safe to re-run.
 */
class RestoreRolePermissionsFromLegacySeeder extends Seeder
{
    /** Legacy connection, configured as DB_OLD_* in .env. */
    private const LEGACY_CONNECTION = 'mysql_old';

    public function run(): void
    {
        $legacy = DB::connection(self::LEGACY_CONNECTION);

        $legacyRoles = $legacy->table('roles')->orderBy('id')->get();

        if ($legacyRoles->isEmpty()) {
            $this->command->warn('No roles in the legacy database — nothing to restore.');

            return;
        }

        $rolesCreated = 0;
        $permissionsCreated = 0;
        $grantsAdded = 0;

        DB::transaction(function () use (
            $legacy,
            $legacyRoles,
            &$rolesCreated,
            &$permissionsCreated,
            &$grantsAdded
        ) {
            foreach ($legacyRoles as $legacyRole) {

                $role = $this->resolveRole($legacyRole->name, $rolesCreated);

                $names = $legacy->table('role_has_permissions as rp')
                    ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
                    ->where('rp.role_id', $legacyRole->id)
                    ->orderBy('p.name')
                    ->pluck('p.name');

                if ($names->isEmpty()) {
                    $this->command->line(sprintf(
                        '  %-22s legacy has no permissions — skipped',
                        $legacyRole->name
                    ));

                    continue;
                }

                // Spatie only attaches a permission to a role on the same guard,
                // so each one is resolved against the guard this role actually
                // uses here rather than the guard the legacy row carried.
                $permissions = $names
                    ->map(fn (string $name) => $this->resolvePermission($name, $role->guard_name, $permissionsCreated))
                    ->all();

                $before = $role->permissions()->count();

                $role->givePermissionTo($permissions);

                $added = $role->permissions()->count() - $before;
                $grantsAdded += $added;

                $this->command->line(sprintf(
                    '  %-22s legacy=%-4d added=%-4d now=%d',
                    $legacyRole->name,
                    $names->count(),
                    $added,
                    $before + $added
                ));
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command->info(sprintf(
            'Done. Roles created: %d | Permissions created: %d | Grants added: %d',
            $rolesCreated,
            $permissionsCreated,
            $grantsAdded
        ));
    }

    /**
     * Match a legacy role by name, creating it only when this install has none.
     *
     * Matching ignores the guard on purpose: the legacy database put every role
     * on the `user` guard, while Customer authenticates on its own guard here.
     * Matching on name + legacy guard would create a duplicate Customer role.
     */
    private function resolveRole(string $name, int &$created): Role
    {
        $role = Role::withTrashed()->where('name', $name)->first();

        if ($role) {
            if ($role->trashed()) {
                $role->restore();
            }

            return $role;
        }

        $created++;

        return Role::create([
            'name' => $name,
            'guard_name' => $name === 'Customer' ? 'customer' : 'user',
        ]);
    }

    private function resolvePermission(string $name, string $guard, int &$created): Permission
    {
        $permission = Permission::withTrashed()
            ->where('name', $name)
            ->where('guard_name', $guard)
            ->first();

        if ($permission) {
            if ($permission->trashed()) {
                $permission->restore();
            }

            return $permission;
        }

        $created++;

        return Permission::create([
            'name' => $name,
            'guard_name' => $guard,
        ]);
    }
}
