<?php

namespace App\Http\Controllers;

use App\Models\CompanyActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompanyActivityLogController extends Controller
{
    /**
     * Authorize that the current authenticated user is Company Owner.
     */
    protected function authorizeOwner(): User
    {
        $user = Auth::user();
        if (!$user || !$user->isOwner()) {
            abort(403, 'Akses ditolak: Hanya Owner yang dapat mengakses log aktivitas perusahaan.');
        }

        return $user;
    }

    /**
     * Display a listing of company activity logs.
     */
    public function index(Request $request)
    {
        $this->authorizeOwner();

        $query = CompanyActivityLog::with('actor');
        $selectedModule = (string) $request->input('module', 'all');
        $modules = ['analisa', 'payroll', 'uang_makan'];
        if (!in_array($selectedModule, array_merge(['all'], $modules), true)) {
            $selectedModule = 'all';
        }

        if ($selectedModule !== 'all') {
            $query->where(function ($q) use ($selectedModule) {
                $q->where('properties->module', $selectedModule);
                if ($selectedModule === 'analisa') {
                    $q->orWhere('action', 'like', 'analisa_%')
                      ->orWhere('resource_type', 'SpreadsheetActivity');
                } elseif ($selectedModule === 'payroll') {
                    $q->orWhere('action', 'like', 'payroll_%')
                      ->orWhere('resource_type', 'like', 'Payroll%');
                } else {
                    $q->orWhere('action', 'like', 'meal_allowance_%')
                      ->orWhere('resource_type', 'like', 'MealAllowance%');
                }
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('resource_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('action')) {
            $query->where('action', trim($request->input('action')));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        $selectedDateLabel = null;
        if ($request->filled('date')) {
            $dateInput = trim((string) $request->input('date'));
            try {
                $parsedJakarta = Carbon::createFromFormat('Y-m-d', $dateInput, 'Asia/Jakarta');
                if ($parsedJakarta && $parsedJakarta->format('Y-m-d') === $dateInput) {
                    $appTz = config('app.timezone', 'Asia/Jakarta');
                    $startBoundary = $parsedJakarta->copy()->startOfDay()->setTimezone($appTz);
                    $endBoundary = $parsedJakarta->copy()->endOfDay()->setTimezone($appTz);
                    $query->whereBetween('created_at', [$startBoundary, $endBoundary]);
                    $selectedDateLabel = $parsedJakarta->copy()->locale('id')->translatedFormat('d F Y');
                }
            } catch (\Throwable) {
                // Ignore invalid date input gracefully without failing query
            }
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'email', 'role']);

        $appTz = config('app.timezone', 'Asia/Jakarta');
        $todayStart = now('Asia/Jakarta')->startOfDay()->setTimezone($appTz);
        $todayEnd = now('Asia/Jakarta')->endOfDay()->setTimezone($appTz);

        $stats = [
            'total_logs' => CompanyActivityLog::count(),
            'today_logs' => CompanyActivityLog::whereBetween('created_at', [$todayStart, $todayEnd])->count(),
            'user_actions' => CompanyActivityLog::where('action', 'like', 'user_%')->orWhere('action', 'role_changed')->count(),
            'system_actions' => CompanyActivityLog::where('action', 'like', 'year_%')->count(),
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'stats' => $stats,
                'selected_date_label' => $selectedDateLabel,
                'selected_module' => $selectedModule,
                'table_html' => view('company.activity_logs.partials.table', compact('logs'))->render(),
            ]);
        }

        return view('company.activity_logs.index', compact('logs', 'users', 'stats', 'selectedDateLabel', 'selectedModule'));
    }
}

