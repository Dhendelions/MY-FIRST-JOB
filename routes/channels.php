<?php

use App\Models\MonthlyWorkspace;
use App\Models\PayrollPeriod;
use App\Models\SpreadsheetSheet;
use App\Models\User;
use App\Services\WorkspaceSecurityService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return (int) $user->id === (int) $id;
});

/*
|--------------------------------------------------------------------------
| Analisa Worksheet Presence Channel
|--------------------------------------------------------------------------
| Authorized for active group members (and Owner) with additional checks
| for Admin users: workspace not archived, sheet not restricted for role,
| and operational year/workspace password unlocked in the current session.
*/
Broadcast::channel('analisa.sheet.{sheetId}', function (User $user, int $sheetId) {
    $user->refresh();
    if (!$user->isActive()) {
        return false;
    }

    $sheet = SpreadsheetSheet::with(['group.monthlyWorkspace.year'])->find($sheetId);
    if (!$sheet || !$sheet->group) {
        return false;
    }

    if (!$user->isOwner() && !$sheet->group->isMember($user->id)) {
        return false;
    }

    if ($user->isAdmin()) {
        if (WorkspaceSecurityService::isGroupArchived($sheet->group) || $sheet->isArchived()) {
            return false;
        }

        $memberRole = $sheet->group->getMemberRole($user->id);
        if ($sheet->isRestrictedForRole($memberRole)) {
            return false;
        }

        $operationalYear = $sheet->group->operationalYearModel();
        if ($operationalYear && (!$operationalYear->hasPassword() || !$operationalYear->isUnlockedForUser($user->id))) {
            return false;
        }

        if ($sheet->group->hasPassword() && !$sheet->group->isUnlockedForSession()) {
            return false;
        }
    }

    return [
        'id' => (int) $user->id,
        'name' => $user->name,
        'role' => $user->display_role,
    ];
});

/*
|--------------------------------------------------------------------------
| Payroll Period Presence Channel (Strictly Owner-Only)
|--------------------------------------------------------------------------
| Never broadcast or expose Payroll WebSocket streams to Admin or inactive accounts.
*/
Broadcast::channel('payroll.period.{periodId}', function (User $user, int $periodId) {
    $user->refresh();
    if (!$user->isOwner() || !$user->isActive()) {
        return false;
    }

    if (!PayrollPeriod::whereKey($periodId)->exists()) {
        return false;
    }

    return [
        'id' => (int) $user->id,
        'name' => $user->name,
        'role' => $user->display_role,
    ];
});

/*
|--------------------------------------------------------------------------
| Uang Makan Monthly Workspace Presence Channel
|--------------------------------------------------------------------------
| Authorized for Owner and unlocked active Admin members of the month's group.
*/
Broadcast::channel('meal-allowance.workspace.{workspaceId}', function (User $user, int $workspaceId) {
    $user->refresh();
    if (!$user->isActive()) {
        return false;
    }

    $workspace = MonthlyWorkspace::with(['year', 'group'])->find($workspaceId);
    if (!$workspace) {
        return false;
    }

    if ($user->isAdmin()) {
        if ($workspace->year?->isArchived() || WorkspaceSecurityService::isYearArchived((int) ($workspace->year?->year ?? 0))) {
            return false;
        }
        if (!$workspace->group || !$workspace->group->isMember($user->id)) {
            return false;
        }
        if (!$workspace->year?->hasPassword() || !$workspace->year->isUnlockedForUser($user->id)) {
            return false;
        }
        if ($workspace->group->hasPassword() && !$workspace->group->isUnlockedForSession()) {
            return false;
        }
    }

    return [
        'id' => (int) $user->id,
        'name' => $user->name,
        'role' => $user->display_role,
    ];
});
