<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\SpreadsheetController;
use App\Http\Controllers\CompanyYearController;
use App\Http\Controllers\CompanyUserController;
use App\Http\Controllers\CompanyActivityLogController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\MealAllowanceController;
use App\Http\Middleware\EnsureWorkspaceAdminReauthentication;
use App\Http\Middleware\EnsureWorkspaceAccess;
use App\Http\Middleware\EnsurePayrollOwner;

/*
|--------------------------------------------------------------------------
| Web Routes - Dadhen Mandiri Collaborative Spreadsheet Platform
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Authentication Routes (Guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Logout (Authenticated only)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware(['auth', EnsureWorkspaceAdminReauthentication::class]);

// Protected Application Routes (Strictly Authenticated)
Route::middleware(['auth', EnsureWorkspaceAdminReauthentication::class, EnsureWorkspaceAccess::class])->group(function () {
    
    // Dashboard & Overview
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/owner-kpis', [DashboardController::class, 'ownerKpis'])->name('dashboard.owner-kpis');
    
    // Friends & Colleague Networking
    Route::get('/friends/search', [DashboardController::class, 'searchFriends'])->name('friends.search');
    Route::get('/friends/list', [DashboardController::class, 'getFriendsData'])->name('friends.list');
    Route::post('/friends', [DashboardController::class, 'addFriend'])->name('friends.store');
    Route::post('/friends/{friendship}/accept', [DashboardController::class, 'acceptFriend'])->name('friends.accept');
    Route::delete('/friends/{friendship}', [DashboardController::class, 'removeFriend'])->name('friends.remove');
    
    // User Profile (Public Viewable Profile)
    Route::get('/users/{user}/profile', [DashboardController::class, 'showProfile'])->name('users.profile');
    
    Route::post('/notifications/read-all', [DashboardController::class, 'markNotificationsRead'])->name('notifications.read-all');

    // Company Operational Year Management & Analytics
    Route::get('/company/year/{year}', [CompanyYearController::class, 'show'])->name('company.year');
    Route::get('/company/year/{year}/month/{month}', [CompanyYearController::class, 'showMonth'])->name('company.month');
    Route::get('/company/year/{year}/month/{month}/payroll/{sheet?}', [PayrollController::class, 'workspace'])
        ->middleware(EnsurePayrollOwner::class)
        ->whereIn('sheet', ['absensi', 'borongan', 'payroll', 'thr'])
        ->name('payroll.workspace');
    Route::get('/company/year/{year}/month/{month}/uang-makan', [MealAllowanceController::class, 'workspace'])
        ->name('meal-allowance.workspace');
    Route::get('/company/year/{year}/month/{month}/uang-makan/export-xlsx', [MealAllowanceController::class, 'exportXlsx'])
        ->name('meal-allowance.export');
    Route::post('/company/year/{year}/unlock', [CompanyYearController::class, 'unlock'])->name('company.year.unlock');
    Route::post('/company/year/{year}/password', [CompanyYearController::class, 'setPassword'])->name('company.year.password');
    Route::post('/company/years', [CompanyYearController::class, 'store'])->name('company.years.store');
    Route::post('/company/years/{year}/archive', [CompanyYearController::class, 'archive'])->name('company.years.archive');
    Route::post('/company/years/{year}/restore', [CompanyYearController::class, 'restore'])->name('company.years.restore');
    Route::delete('/company/years/{year}', [CompanyYearController::class, 'destroy'])->name('company.years.destroy');
    Route::get('/company/analytics', [CompanyYearController::class, 'analytics'])->name('company.analytics');
    Route::get('/company/yearly-comparison', [CompanyYearController::class, 'yearlyComparison'])->name('company.yearly-comparison');

    // Company User Management (Owner Only)
    Route::get('/company/users', [CompanyUserController::class, 'index'])->name('company.users.index');
    Route::post('/company/users', [CompanyUserController::class, 'store'])->name('company.users.store');
    Route::put('/company/users/{user}', [CompanyUserController::class, 'update'])->name('company.users.update');
    Route::post('/company/users/{user}/role', [CompanyUserController::class, 'changeRole'])->name('company.users.role');
    Route::post('/company/users/{user}/toggle-status', [CompanyUserController::class, 'toggleStatus'])->name('company.users.toggle-status');
    Route::post('/company/users/{user}/reset-password', [CompanyUserController::class, 'resetPassword'])->name('company.users.reset-password');
    Route::delete('/company/users/{user}', [CompanyUserController::class, 'destroy'])->name('company.users.destroy');

    // Company Activity Logs (Owner Only)
    Route::get('/company/activity-logs', [CompanyActivityLogController::class, 'index'])->name('company.activity-logs.index');

    // Group Workspace & Sheets (Verified in GroupController)
    Route::get('/company/workspace/{year}/{month}/{sheetName?}', [GroupController::class, 'companyWorkspace'])->name('company.workspace');
    Route::get('/groups/{group}/workspace/{sheet?}', [GroupController::class, 'workspace'])->name('group.workspace');
    Route::get('/groups/{group}/search-users', [GroupController::class, 'searchUsers'])->name('groups.users.search');
    Route::post('/groups/{group}/unlock', [GroupController::class, 'unlock'])->name('groups.unlock');
    Route::post('/groups/{group}/leave', [GroupController::class, 'leaveWorkspace'])->name('groups.leave')->middleware('throttle:15,1');
    Route::post('/groups/bulk-destroy', [GroupController::class, 'bulkDestroy'])->name('groups.bulk-destroy');
    Route::post('/groups/{group}/members', [GroupController::class, 'addMember'])->name('groups.members.add');
    Route::put('/groups/{group}/members/{member}', [GroupController::class, 'updateMemberRole'])->name('groups.members.update');
    Route::delete('/groups/{group}/members/{member}', [GroupController::class, 'removeMember'])->name('groups.members.remove');
    Route::put('/groups/{group}', [GroupController::class, 'update'])->name('groups.update');
    Route::delete('/groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');
    Route::get('/groups/{group}/backup-xlsx', [GroupController::class, 'backupXlsx'])->name('groups.backup');

    // Sheet operations
    Route::post('/groups/{group}/sheets', [GroupController::class, 'addSheet'])->name('groups.sheets.add');
    Route::put('/sheets/{sheet}/rename', [GroupController::class, 'renameSheet'])->name('sheets.rename');
    Route::post('/sheets/{sheet}/duplicate', [GroupController::class, 'duplicateSheet'])->name('sheets.duplicate');
    Route::delete('/sheets/{sheet}', [GroupController::class, 'deleteSheet'])->name('sheets.delete');

    // Spreadsheet Endpoints
    Route::get('/spreadsheet/export/{sheet}', [SpreadsheetController::class, 'exportCsv'])->name('spreadsheet.export');
    Route::post('/spreadsheet/import/{sheet}', [SpreadsheetController::class, 'importCsv'])->name('spreadsheet.import');
    Route::post('/spreadsheet/cell', [SpreadsheetController::class, 'saveCell'])->name('spreadsheet.cell.save');
    Route::post('/spreadsheet/column/{sheet}', [SpreadsheetController::class, 'addColumn'])->name('spreadsheet.column.add');
    Route::delete('/spreadsheet/column/{column}', [SpreadsheetController::class, 'deleteColumn'])->name('spreadsheet.column.delete');
    Route::put('/spreadsheet/column/{column}', [SpreadsheetController::class, 'updateColumn'])->name('spreadsheet.column.update');
    Route::post('/spreadsheet/row/{sheet}', [SpreadsheetController::class, 'addRow'])->name('spreadsheet.row.add');
    Route::delete('/spreadsheet/row/{row}', [SpreadsheetController::class, 'deleteRow'])->name('spreadsheet.row.delete');

    // Payroll Backend & Formula Parity API Contracts (Strictly Owner Only)
    Route::prefix('/company/payroll')->middleware(EnsurePayrollOwner::class)->name('payroll.')->group(function () {
        Route::get('/analytics/{year?}', [PayrollController::class, 'analytics'])->name('analytics');
        Route::get('/employees', [PayrollController::class, 'listEmployees'])->name('employees.index');
        Route::post('/employees', [PayrollController::class, 'storeEmployee'])->name('employees.store');
        Route::put('/employees/{employee}', [PayrollController::class, 'updateEmployee'])->name('employees.update');
        Route::delete('/employees/{employee}', [PayrollController::class, 'destroyEmployee'])->name('employees.destroy');

        Route::get('/periods/{year}/{month}', [PayrollController::class, 'showPeriod'])->name('periods.show');
        Route::get('/periods/{year}/{month}/export-xlsx', [PayrollController::class, 'exportXlsx'])->name('export');
        Route::post('/periods/{year}/{month}/assign-employees', [PayrollController::class, 'assignEmployees'])->name('periods.assign-employees');
        Route::post('/periods/{year}/{month}/recalculate', [PayrollController::class, 'recalculatePeriod'])->name('periods.recalculate');
        Route::get('/periods/{year}/{month}/formula-audit', [PayrollController::class, 'formulaAudit'])->name('periods.formula-audit');

        Route::get('/periods/{year}/{month}/absensi', [PayrollController::class, 'showAbsensi'])->name('absensi.show');
        Route::put('/absensi/{attendance}/day/{dayNumber}', [PayrollController::class, 'updateAttendanceDay'])->name('absensi.update-day');
        Route::put('/absensi/{attendance}/prior-absen', [PayrollController::class, 'updatePriorAbsen'])->name('absensi.update-prior-absen');

        Route::get('/periods/{year}/{month}/borongan', [PayrollController::class, 'showBorongan'])->name('borongan.show');
        Route::post('/periods/{year}/{month}/borongan/batches', [PayrollController::class, 'storeBoronganBatch'])->name('borongan.batches.store');
        Route::put('/borongan/batches/{batch}', [PayrollController::class, 'updateBoronganBatch'])->name('borongan.batches.update');
        Route::delete('/borongan/batches/{batch}', [PayrollController::class, 'destroyBoronganBatch'])->name('borongan.batches.destroy');
        Route::put('/borongan/batches/{batch}/worker-item', [PayrollController::class, 'upsertBoronganItem'])->name('borongan.items.upsert');
        Route::put('/periods/{year}/{month}/borongan/reconciliation', [PayrollController::class, 'updateBoronganReconciliation'])->name('borongan.reconciliation.update');

        Route::get('/periods/{year}/{month}/records', [PayrollController::class, 'showPayrollRecords'])->name('records.index');
        Route::put('/records/{record}', [PayrollController::class, 'updatePayrollRecord'])->name('records.update');
        Route::put('/records/{record}/payment-status', [PayrollController::class, 'updatePayrollPaymentStatus'])->name('records.payment-status');

        Route::get('/periods/{year}/{month}/thr', [PayrollController::class, 'showThr'])->name('thr.index');
        Route::put('/thr/{thrRecord}', [PayrollController::class, 'updateThrRecord'])->name('thr.update');
    });
});
