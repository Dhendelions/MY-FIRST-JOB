<?php

namespace App\Services;

use App\Models\User;

class CompanyUserStatisticsService
{
    /**
     * Authoritative company user statistics calculated directly from the current database state.
     *
     * @return array{total: int, owners: int, admins: int, active: int, inactive: int}
     */
    public function getSummary(): array
    {
        $total = (int) User::query()->count();
        $owners = (int) User::query()
            ->whereRaw("LOWER(TRIM(COALESCE(role, 'admin'))) = 'owner'")
            ->count();
        $admins = (int) User::query()
            ->whereRaw("LOWER(TRIM(COALESCE(role, 'admin'))) != 'owner'")
            ->count();
        $active = (int) User::query()
            ->where('is_active', true)
            ->count();
        $inactive = (int) User::query()
            ->where('is_active', false)
            ->count();

        return [
            'total' => $total,
            'owners' => $owners,
            'admins' => $admins,
            'active' => $active,
            'inactive' => $inactive,
        ];
    }
}
