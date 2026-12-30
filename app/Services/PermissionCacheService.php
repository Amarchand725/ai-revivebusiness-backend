<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PermissionCacheService
{
    public function forgetUser(Model $user): void
    {
        Cache::forget("user_permissions_{$user->getKey()}");
    }

    public function forgetRoleUsers(Role $role): void
    {
        $userModel = $role->users()->getRelated();
        $keyName = $userModel->getQualifiedKeyName();

        $role->users()->pluck($keyName)->each(
            fn ($id) => Cache::forget("user_permissions_{$id}")
        );
    }
}
