<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\DashboardKpiService;

class DashboardController extends Controller
{
    /**
     * Dashboard Overview View with role-based KPIs & Company Workspace Catalog from Database.
     */
    public function index()
    {
        $user = Auth::user();
        if ($user) {
            $user->refresh();
        }

        // Admin workspace re-authentication safety: returning to dashboard clears all active workspace unlocks
        if ($user && $user->isAdmin()) {
            request()->session()->forget([
                'admin_authenticated_years',
                'admin_year_auth',
                'admin_workspace_auth',
                'admin_workspace_context',
                'workspace_exit_context',
                'workspace_exit_target',
            ]);
            foreach (array_keys(request()->session()->all()) as $key) {
                if (
                    str_starts_with($key, 'year_unlocked_') ||
                    str_starts_with($key, 'workspace_unlocked_') ||
                    str_starts_with($key, 'sheet_unlocked_') ||
                    str_starts_with($key, 'admin_year_auth_')
                ) {
                    request()->session()->forget($key);
                }
            }
            request()->session()->save();
        }

        $userGroupIds = $user->groups()->pluck('fisheries_groups.id');
        $totalMembers = GroupMember::whereIn('group_id', $userGroupIds)->where('status', 'Aktif')->count();

        // Owner-only Executive KPIs (strictly guarded server-side; non-Owners receive null)
        $ownerKpis = ($user && $user->isOwner() && $user->isActive())
            ? app(DashboardKpiService::class)->getOwnerDashboardKpis($user)
            : null;

        // User notifications from database
        $notifications = $user->notifications()->take(10)->get();
        $unreadCount = $user->unreadNotifications()->count();

        // Centralized Company Workspace: Operational Years & Monthly Workspaces
        $operationalYears = \App\Models\OperationalYear::with(['monthlyWorkspaces.group.sheets'])
            ->orderBy('year', 'desc')
            ->get();

        return view('dashboard', compact(
            'user',
            'operationalYears',
            'totalMembers',
            'ownerKpis',
            'notifications',
            'unreadCount',
        ));
    }

    /**
     * Owner-only JSON KPI endpoint for real-time executive summary retrieval.
     */
    public function ownerKpis(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->refresh();
        }

        abort_unless(
            $user && $user->isOwner() && $user->isActive(),
            403,
            'Akses ditolak: Ringkasan KPI eksekutif hanya dapat diakses oleh Owner aktif.'
        );

        $year = $request->filled('year') ? (int) $request->query('year') : null;
        $kpis = app(DashboardKpiService::class)->getOwnerDashboardKpis($user, $year);

        return response()->json([
            'status' => 'success',
            'data' => $kpis,
        ]);
    }

    /**
     * View Public User Profile.
     * Strictly protects sensitive data (no password, token, or private data).
     */
    public function showProfile(Request $request, User $user)
    {
        $currentUser = Auth::user();

        // Calculate public stats
        $totalWorkspaces = $user->groups()->count();

        $profileData = [
            'id' => $user->id,
            'name' => $user->name,
            'role_title' => $user->role_title ?? 'Anggota Tim',
            'avatar_url' => $user->avatar_url,
            'joined_since' => $user->created_at ? $user->created_at->translatedFormat('d F Y') : 'Baru Bergabung',
            'total_workspaces' => $totalWorkspaces,
            'is_self' => $currentUser && $currentUser->id === $user->id,
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'user' => $profileData,
            ]);
        }

        return view('users.profile', compact('profileData'));
    }

    /**
     * Mark all notifications as read.
     */
    public function markNotificationsRead()
    {
        Auth::user()->unreadNotifications()->update(['is_read' => true]);
        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
