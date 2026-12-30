<?php

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * `full-access`: users holding it (directly or via a role) see every record
     * instead of only their own / their team's. See User::hasFullAccess().
     */
    public function up(): void
    {
        Permission::withTrashed()->firstOrCreate(
            ['name' => 'full-access', 'guard_name' => 'user']
        )->restore();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'full-access')->where('guard_name', 'user')->forceDelete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
