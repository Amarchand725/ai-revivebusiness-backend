<?php

namespace App\Services;

use App\Models\User;

class DashboardAccessService
{
    /**
     * Resolve dashboard composition separately from record visibility.
     * Permissions take precedence; roles provide backwards-compatible defaults.
     */
    public function for(User $user): array
    {
        if ($user->hasFullAccess()) {
            return ['type' => 'company', 'scope' => 'all'];
        }

        $profiles = config('dashboard.profiles', []);

        foreach ($profiles as $type => $profile) {
            if ($user->can($profile['permission'])) {
                return ['type' => $type, 'scope' => $profile['scope']];
            }
        }

        foreach ($profiles as $type => $profile) {
            if (!empty($profile['roles']) && $user->hasRole($profile['roles'])) {
                return ['type' => $type, 'scope' => $profile['scope']];
            }
        }

        // Preserve team visibility for established team-level roles using the
        // same central role grouping as the rest of record access.
        if ($user->hasAnyRole(config('access.team_roles', []))) {
            return ['type' => 'dba', 'scope' => 'team'];
        }

        return [
            'type' => config('dashboard.default_type', 'dba'),
            'scope' => 'self',
        ];
    }
}
