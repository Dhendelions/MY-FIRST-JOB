<?php

namespace App\Http\Controllers;

use App\Models\OperationalYear;
use App\Services\CompanyAnalyticsService;
use App\Services\CompanyWorkspaceInitializer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CompanyYearController extends Controller
{
    public function __construct(
        private CompanyAnalyticsService $analyticsService
    ) {
    }

    /**
     * Create a new Operational Year with 12 monthly workspaces and 60 spreadsheet sheets.
     * Only Company Owner can create an operational year.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isOwner()) {
            abort(403, 'Akses ditolak: Hanya Owner yang memiliki izin untuk membuat tahun operasional baru.');
        }

        $validated = $request->validate([
            'year' => [
                'required',
                'integer',
                'digits:4',
                'unique:operational_years,year',
            ],
        ], [
            'year.required' => 'Tahun operasional wajib diisi.',
            'year.integer' => 'Tahun harus berupa bilangan bulat.',
            'year.digits' => 'Tahun harus berupa format 4 digit angka.',
            'year.unique' => 'Tahun operasional :input sudah terdaftar.',
        ]);

        $yearNumber = (int) $validated['year'];
        $initializer = app(CompanyWorkspaceInitializer::class);
        $operationalYear = $initializer->provisionYear($yearNumber, $user->id, false);

        \App\Services\ActivityLogger::log('year_created', "Tahun operasional {$yearNumber} berhasil dibuat dengan 12 workspace bulanan.", $operationalYear, [
            'year' => $yearNumber,
            'created_by' => $user->name,
        ], $user);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Tahun operasional {$yearNumber} dan 12 workspace bulanan berhasil dibuat.",
                'data' => [
                    'year' => $operationalYear->year,
                    'is_active' => $operationalYear->is_active,
                    'is_archived' => $operationalYear->is_archived,
                    'monthly_workspaces_count' => $operationalYear->monthlyWorkspaces()->count(),
                ],
            ], 201);
        }

        return back()->with('success', "Tahun operasional {$yearNumber} berhasil dibuat dengan 12 workspace bulanan dan 60 lembar kerja.");
    }

    /**
     * Archive an active operational year.
     * Only Company Owner can archive an operational year.
     */
    public function archive(OperationalYear $year, Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isOwner()) {
            abort(403, 'Akses ditolak: Hanya Owner yang memiliki izin untuk mengarsipkan tahun operasional.');
        }

        $year->archive();

        \App\Services\ActivityLogger::log('year_archived', "Tahun operasional {$year->year} berhasil diarsipkan menjadi read-only.", $year, [
            'year' => $year->year,
            'archived_by' => $user->name,
        ], $user);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Tahun operasional {$year->year} berhasil diarsipkan (read-only).",
                'data' => [
                    'year' => $year->year,
                    'status' => 'archived',
                    'is_archived' => true,
                    'is_active' => false,
                ],
            ]);
        }

        return back()->with('success', "Tahun operasional {$year->year} berhasil diarsipkan. Semua lembar kerja di tahun ini kini bersifat hanya baca (read-only).");
    }

    /**
     * Restore an archived operational year to active status.
     * Only Company Owner can restore an operational year.
     */
    public function restore(OperationalYear $year, Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isOwner()) {
            abort(403, 'Akses ditolak: Hanya Owner yang memiliki izin untuk memulihkan tahun operasional.');
        }

        $year->restore();

        \App\Services\ActivityLogger::log('year_restored', "Tahun operasional {$year->year} dipulihkan menjadi aktif.", $year, [
            'year' => $year->year,
            'restored_by' => $user->name,
        ], $user);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Tahun operasional {$year->year} berhasil dipulihkan menjadi aktif.",
                'data' => [
                    'year' => $year->year,
                    'status' => 'active',
                    'is_archived' => false,
                    'is_active' => true,
                ],
            ]);
        }

        return back()->with('success', "Tahun operasional {$year->year} berhasil dipulihkan menjadi aktif. Pengeditan lembar kerja diizinkan kembali.");
    }

    /**
     * Company Analytics: Centralized company analysis module with 5 sub-modules:
     * 1. Overview (Ringkasan)
     * 2. Financial Analytics (Analitik Keuangan)
     * 3. Operational Analytics (Analitik Operasional)
     * 4. Payroll Analytics (Analitik Payroll)
     * 5. Yearly Comparison (Komparasi Tahunan)
     *
     * Strictly restricted to active Owner accounts (verified authoritatively from DB).
     */
    public function analytics(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->refresh();
        }
        if (!$user || !$user->isOwner() || !$user->isActive()) {
            abort(403, 'Akses ditolak: Hanya Owner yang memiliki wewenang untuk mengakses Company Analytics.');
        }

        $activeTab = $request->query('tab', 'overview');
        $validTabs = ['overview', 'financial', 'operational', 'payroll', 'meal_allowance', 'comparison'];
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'overview';
        }

        $selectedYearVal = $request->has('year') && is_numeric($request->query('year'))
            ? (int) $request->query('year')
            : null;
        $monthRaw = $request->query('month');
        $selectedMonth = (is_numeric($monthRaw) && (int) $monthRaw >= 1 && (int) $monthRaw <= 12)
            ? (int) $monthRaw
            : null;

        $filters = [
            'month_from' => $request->query('month_from'),
            'month_to' => $request->query('month_to'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'commodity' => $request->query('commodity'),
            'product' => $request->query('product'),
        ];

        $overviewData = $this->analyticsService->getCompanyOverview($selectedYearVal, $selectedMonth, $user, $filters);
        $appliedFilters = $overviewData['applied_filters'] ?? $this->analyticsService->normalizeFilters($selectedMonth, $filters);
        $selectedMonth = $appliedFilters['month'] ?? $selectedMonth;
        $filterOptions = $overviewData['filter_options'] ?? ['commodities' => [], 'products' => []];

        $allYears = $overviewData['all_years'];
        $selectedYear = $overviewData['selected_year'];

        // Detail data loaded strictly for the active tab (memoized in-service to avoid repeated aggregation)
        $financialData = null;
        $operationalData = null;
        $payrollData = null;
        $mealAllowanceData = null;
        $comparisonData = null;

        if ($selectedYear) {
            if ($activeTab === 'financial' || $activeTab === 'overview') {
                $financialData = $this->analyticsService->getFinancialAnalytics($selectedYear, $selectedMonth, $filters);
            }
            if ($activeTab === 'operational' || $activeTab === 'overview') {
                $operationalData = $this->analyticsService->getOperationalAnalytics($selectedYear, $selectedMonth, $filters);
            }
            if ($activeTab === 'payroll') {
                $payrollData = $this->analyticsService->getPayrollAnalytics($selectedYear, $selectedMonth, $user, $filters);
            }
            if ($activeTab === 'meal_allowance') {
                $mealAllowanceData = $this->analyticsService->getMealAllowanceAnalytics($selectedYear, $selectedMonth, $user, $filters);
            }
        }

        if ($activeTab === 'comparison') {
            $comparisonData = $this->analyticsService->getYearlyComparison($user, $filters);
        }

        $monthOptions = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'active_tab' => $activeTab,
                'selected_month' => $selectedMonth,
                'applied_filters' => $appliedFilters,
                'filter_options' => $filterOptions,
                'overview' => $overviewData,
                'financial' => $financialData,
                'operational' => $operationalData,
                'payroll' => $payrollData,
                'meal_allowance' => $mealAllowanceData,
                'comparison' => $comparisonData,
            ]);
        }

        return view('company.analytics', compact(
            'user',
            'activeTab',
            'allYears',
            'selectedYear',
            'selectedMonth',
            'appliedFilters',
            'filterOptions',
            'monthOptions',
            'overviewData',
            'financialData',
            'operationalData',
            'payrollData',
            'mealAllowanceData',
            'comparisonData'
        ));
    }

    /**
     * Export consolidated Uang Makan recap (monthly summary + transaction rows) as XLSX.
     * Strictly Owner Only.
     */
    public function exportMealAllowanceRecap(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->refresh();
        }
        if (!$user || !$user->isOwner() || !$user->isActive()) {
            abort(403, 'Akses ditolak: Hanya Owner yang dapat mengekspor rekap Uang Makan.');
        }

        $selectedYearVal = $request->filled('year') ? (int) $request->query('year') : null;
        $selectedYear = $selectedYearVal
            ? OperationalYear::where('year', $selectedYearVal)->firstOrFail()
            : OperationalYear::orderByDesc('year')->firstOrFail();

        $monthRaw = $request->query('month');
        $selectedMonth = (is_numeric($monthRaw) && (int) $monthRaw >= 1 && (int) $monthRaw <= 12)
            ? (int) $monthRaw
            : null;

        $analytics = $this->analyticsService->getMealAllowanceAnalytics($selectedYear, $selectedMonth, $user);
        $recap = $analytics['monthly_recap'] ?? [];
        $sum = $analytics['summary'] ?? [];

        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Rekap Uang Makan');

        $sheet->setCellValue('A1', 'REKAPITULASI UANG MAKAN — PT DADHEN MANDIRI');
        $sheet->setCellValue('A2', 'Tahun Operasional: ' . $selectedYear->year . ($selectedMonth ? ' (Bulan ke-' . $selectedMonth . ')' : ' (Setahun Penuh)'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = ['NO', 'BULAN', 'TOTAL NOMINAL (RP)', 'HARI TERCATAT', 'JUMLAH ITEM', 'KUANTITAS (KG)', 'SELISIH MOM (%)', 'STATUS'];
        foreach ($headers as $idx => $label) {
            $col = chr(65 + $idx);
            $sheet->setCellValue($col . '4', $label);
            $sheet->getColumnDimension($col)->setWidth([8, 16, 22, 16, 16, 18, 18, 16][$idx]);
        }
        $sheet->getStyle('A4:H4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:H4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('142B4A');

        $rowIdx = 5;
        foreach ($recap as $i => $row) {
            $sheet->setCellValue('A' . $rowIdx, $i + 1);
            $sheet->setCellValue('B' . $rowIdx, $row['name']);
            $sheet->setCellValue('C' . $rowIdx, (float) $row['total_amount']);
            $sheet->getStyle('C' . $rowIdx)->getNumberFormat()->setFormatCode('"Rp" #,##0');
            $sheet->setCellValue('D' . $rowIdx, (int) $row['active_days']);
            $sheet->setCellValue('E' . $rowIdx, (int) $row['entries_count']);
            $sheet->setCellValue('F' . $rowIdx, (float) $row['total_quantity_kg']);
            $sheet->setCellValue('G' . $rowIdx, $row['mom_pct'] !== null ? ($row['mom_pct'] . '%') : '-');
            $sheet->setCellValue('H' . $rowIdx, $row['has_data'] ? $row['status'] : 'Belum ada catatan');
            $rowIdx++;
        }

        $sheet->setCellValue('B' . $rowIdx, 'TOTAL TAHUNAN');
        $sheet->setCellValue('C' . $rowIdx, (float) ($sum['total_amount'] ?? 0));
        $sheet->getStyle('C' . $rowIdx)->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $sheet->setCellValue('D' . $rowIdx, (int) ($sum['total_active_days'] ?? 0));
        $sheet->setCellValue('E' . $rowIdx, (int) ($sum['total_entries_count'] ?? 0));
        $sheet->setCellValue('F' . $rowIdx, (float) ($sum['total_quantity_kg'] ?? 0));
        $sheet->getStyle('A' . $rowIdx . ':H' . $rowIdx)->getFont()->setBold(true);
        $sheet->getStyle('A' . $rowIdx . ':H' . $rowIdx)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDF2F7');
        $sheet->getStyle('C5:F' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Detail Sheet: Transaksi Uang Makan
        $detailSheet = $workbook->createSheet();
        $detailSheet->setTitle('Detail Transaksi');
        $detailHeaders = ['BULAN', 'TANGGAL', 'NAMA BARANG', 'JUMLAH/KG', 'HARGA (RP)'];
        foreach ($detailHeaders as $idx => $label) {
            $col = chr(65 + $idx);
            $detailSheet->setCellValue($col . '1', $label);
            $detailSheet->getColumnDimension($col)->setWidth([16, 18, 34, 18, 22][$idx]);
        }
        $detailSheet->getStyle('A1:E1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $detailSheet->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('B45309');

        $dRow = 2;
        foreach ($recap as $monthRow) {
            foreach ($monthRow['entries'] as $entry) {
                $detailSheet->setCellValue('A' . $dRow, $monthRow['name']);
                $detailSheet->setCellValueExplicit('B' . $dRow, (string) ($entry['purchase_date'] ?? ''), DataType::TYPE_STRING);
                $detailSheet->setCellValue('C' . $dRow, (string) ($entry['item_name'] ?? ''));
                $detailSheet->setCellValueExplicit('D' . $dRow, (string) ($entry['quantity_kg'] ?? ''), DataType::TYPE_STRING);
                $detailSheet->setCellValue('E' . $dRow, (float) ($entry['price'] ?? 0));
                $detailSheet->getStyle('E' . $dRow)->getNumberFormat()->setFormatCode('"Rp" #,##0');
                $dRow++;
            }
        }

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $tmpPath = $tmpDir . '/rekap_uang_makan_' . $selectedYear->year . '_' . uniqid() . '.xlsx';
        (new Xlsx($workbook))->save($tmpPath);
        $workbook->disconnectWorksheets();

        $filename = $selectedMonth
            ? sprintf('Rekap_Uang_Makan_%d_Bulan_%02d.xlsx', $selectedYear->year, $selectedMonth)
            : sprintf('Rekap_Uang_Makan_%d.xlsx', $selectedYear->year);

        return response()->download(
            $tmpPath,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * Yearly Comparison endpoint (also accessible directly via URL /company/yearly-comparison).
     * Strictly restricted to active Owner accounts (verified authoritatively from DB).
     */
    public function yearlyComparison(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->refresh();
        }
        if (!$user || !$user->isOwner() || !$user->isActive()) {
            abort(403, 'Akses ditolak: Hanya Owner yang memiliki wewenang untuk mengakses Perbandingan Tahunan.');
        }

        $filters = [
            'commodity' => $request->query('commodity'),
            'product' => $request->query('product'),
        ];
        $comparisonData = $this->analyticsService->getYearlyComparison($user, $filters);
        $allYears = $comparisonData['all_years'];
        $comparisonList = $comparisonData['comparison'];

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'comparison' => $comparisonList,
            ]);
        }

        return view('company.comparison', compact('user', 'allYears', 'comparisonList'));
    }

    /**
     * Year-Based Workspace view (/company/year/{year}).
     * Displays all 12 monthly workspaces for the operational year.
     * Admin users must authenticate with the year password if configured.
     * Owner has unrestricted access.
     */
    public function show(Request $request, int $year)
    {
        $operationalYear = OperationalYear::with(['monthlyWorkspaces.group.sheets'])
            ->where('year', $year)
            ->firstOrFail();

        $user = Auth::user();
        abort_if($user->isAdmin() && (\App\Services\WorkspaceSecurityService::isYearArchived($year) || $operationalYear->isArchived()), 403, 'Workspace tahun ini telah diarsipkan dan tidak dapat diakses oleh Admin.');
        $requiresPasswordConfiguration = $user?->isAdmin() && !$operationalYear->hasPassword();
        $isUnlocked = !$requiresPasswordConfiguration && $operationalYear->isUnlockedForUser($user?->id);

        return view('company.year', compact('operationalYear', 'isUnlocked', 'user', 'requiresPasswordConfiguration'));
    }

    /**
     * Monthly Spreadsheet Selection Page (/company/year/{year}/month/{month}).
     * Displays two main balanced cards: Analisa (blue) and Payroll (subtle green).
     */
    public function showMonth(Request $request, int $year, int $month)
    {
        $operationalYear = OperationalYear::where('year', $year)->firstOrFail();
        $user = Auth::user();

        abort_if(
            $user->isAdmin() && (\App\Services\WorkspaceSecurityService::isYearArchived($year) || $operationalYear->isArchived()),
            403,
            'Workspace tahun ini telah diarsipkan dan tidak dapat diakses oleh Admin.'
        );

        if ($user->isAdmin() && !$operationalYear->hasPassword()) {
            return redirect()->route('company.year', $operationalYear->year);
        }

        if ($user->isAdmin() && !$operationalYear->isUnlockedForUser($user->id)) {
            return redirect()->route('company.year', $operationalYear->year);
        }

        $monthlyWorkspace = \App\Models\MonthlyWorkspace::with(['group.sheets'])
            ->where('year_id', $operationalYear->id)
            ->where('month', $month)
            ->firstOrFail();

        $group = $monthlyWorkspace->group;
        $userRole = $group->getMemberRole($user->id) ?? ($user->isOwner() ? 'owner' : 'admin');
        $analisaSheets = $group->sheets->filter(fn ($s) => !$s->isRestrictedForRole($userRole))->values();

        $lastAnalisaActivity = \App\Models\SpreadsheetActivity::with('user')
            ->where('group_id', $group->id)
            ->latest('committed_at')
            ->first();

        $payrollPeriod = null;
        $lastPayrollActivity = null;
        if ($user->isOwner()) {
            $payrollPeriod = $monthlyWorkspace->payrollPeriod
                ?? app(\App\Services\PayrollWorkspaceInitializer::class)->initializePeriod($monthlyWorkspace);

            $lastPayrollActivity = \App\Models\PayrollAuditLog::where('payroll_period_id', $payrollPeriod->id)
                ->latest('created_at')
                ->first();
        }

        return view('company.month', compact(
            'operationalYear',
            'monthlyWorkspace',
            'group',
            'user',
            'analisaSheets',
            'lastAnalisaActivity',
            'payrollPeriod',
            'lastPayrollActivity'
        ));
    }

    /**
     * Unlock a year workspace for the current session.
     */
    public function unlock(Request $request, int $year)
    {
        $operationalYear = OperationalYear::where('year', $year)->firstOrFail();
        $user = Auth::user();

        abort_if($user->isAdmin() && (\App\Services\WorkspaceSecurityService::isYearArchived($year) || $operationalYear->isArchived()), 403, 'Workspace tahun ini telah diarsipkan dan tidak dapat diakses oleh Admin.');

        if ($user->isAdmin() && !$operationalYear->hasPassword()) {
            $message = 'Password ruang kerja belum dikonfigurasi oleh Owner. Admin belum dapat membuka workspace ini.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'configuration_required', 'message' => $message], 409);
            }
            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password workspace wajib diisi.',
        ]);

        if (!$operationalYear->verifyPassword($validated['password'])) {
            $errorMsg = 'Password ruang kerja tahun ' . $year . ' salah. Silakan coba lagi.';
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $errorMsg], 422);
            }
            return back()->with('error', $errorMsg);
        }

        // When switching to a new year, terminate previous year workspace session context
        if ($user->isAdmin()) {
            $session = $request->hasSession() ? $request->session() : session();
            if ($session) {
                $session->forget(['admin_authenticated_years', 'admin_year_auth', 'admin_workspace_auth']);
                foreach (array_keys($session->all()) as $key) {
                    if (str_starts_with($key, 'year_unlocked_') || str_starts_with($key, 'admin_year_auth_') || str_starts_with($key, 'workspace_unlocked_')) {
                        $session->forget($key);
                    }
                }
            }
        }

        $operationalYear->unlockForUser($user->id);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Ruang kerja tahun ' . $year . ' berhasil dibuka.',
                'redirect' => $this->safeWorkspaceRedirect($request, $operationalYear),
            ]);
        }

        return redirect()->to($this->safeWorkspaceRedirect($request, $operationalYear))->with('success', 'Ruang kerja tahun ' . $year . ' berhasil dibuka.');
    }

    /** Only allow a same-origin company or group workspace route as post-unlock destination. */
    private function safeWorkspaceRedirect(Request $request, OperationalYear $year): string
    {
        $fallback = route('company.year', $year->year);
        $candidate = (string) $request->input('redirect_to', '');
        $path = parse_url($candidate, PHP_URL_PATH);
        if (!is_string($path)) {
            return $fallback;
        }

        $expectedPrefix = '/company/workspace/' . $year->year . '/';
        if (str_starts_with($path, $expectedPrefix)) {
            return url($path) . (parse_url($candidate, PHP_URL_QUERY) ? '?' . parse_url($candidate, PHP_URL_QUERY) : '');
        }

        $expectedMonthPrefix = '/company/year/' . $year->year . '/month/';
        if (str_starts_with($path, $expectedMonthPrefix)) {
            return url($path) . (parse_url($candidate, PHP_URL_QUERY) ? '?' . parse_url($candidate, PHP_URL_QUERY) : '');
        }

        // Support /groups/{group}/workspace redirect when group belongs to this operational year
        if (preg_match('#^/groups/(\d+)/workspace#', $path, $matches)) {
            $groupId = (int) $matches[1];
            $group = \App\Models\FisheriesGroup::find($groupId);
            if ($group && (int) $group->operationalYear() === (int) $year->year) {
                return url($path) . (parse_url($candidate, PHP_URL_QUERY) ? '?' . parse_url($candidate, PHP_URL_QUERY) : '');
            }
        }

        return $fallback;
    }

    /**
     * Set or change the password for an operational year.
     * Only Owner can configure workspace passwords.
     * Updating or clearing password increments password_version, invalidating previous Admin sessions.
     */
    public function setPassword(Request $request, int $year)
    {
        $user = Auth::user();
        if (!$user || !$user->isOwner()) {
            abort(403, 'Akses ditolak: Hanya Owner yang memiliki wewenang untuk mengatur password workspace.');
        }

        $operationalYear = OperationalYear::where('year', $year)->firstOrFail();

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:4', 'confirmed'],
        ], [
            'password.min' => 'Password minimal harus 4 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if (empty($validated['password'])) {
            $operationalYear->password = null;
            $operationalYear->increment('password_version');
            $operationalYear->save();

            \App\Services\ActivityLogger::log('year_password_removed', "Password workspace tahun {$year} telah dihapus.", $operationalYear, [
                'year' => $year,
                'configured_by' => $user->name,
            ], $user);

            $message = "Password workspace tahun {$year} berhasil dihapus.";
        } else {
            $operationalYear->password = \Illuminate\Support\Facades\Hash::make($validated['password']);
            $operationalYear->increment('password_version');
            $operationalYear->save();

            \App\Services\ActivityLogger::log('year_password_updated', "Password workspace tahun {$year} berhasil diperbarui.", $operationalYear, [
                'year' => $year,
                'configured_by' => $user->name,
            ], $user);

            $message = "Password workspace berhasil diperbarui.";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'has_password' => $operationalYear->hasPassword(),
                'password_version' => $operationalYear->password_version,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Permanently remove one operational year and only its owned workspace tree.
     * This action is intentionally owner-only and does not touch other years.
     */
    public function destroy(Request $request, OperationalYear $year)
    {
        $user = Auth::user();
        abort_unless($user?->isOwner(), 403, 'Akses ditolak: hanya Owner yang dapat menghapus workspace tahunan.');

        $deleted = DB::transaction(function () use ($year) {
            $lockedYear = OperationalYear::query()->lockForUpdate()->findOrFail($year->id);
            $yearNumber = $lockedYear->year;

            // Delete only groups linked through this year's monthly_workspaces.
            // Database cascades remove their memberships, sheets, rows, columns,
            // cells and spreadsheet activities. No group from another year is selected.
            $groupIds = $lockedYear->monthlyWorkspaces()
                ->lockForUpdate()
                ->pluck('group_id')
                ->filter()
                ->all();

            if ($groupIds !== []) {
                \App\Models\FisheriesGroup::query()->whereIn('id', $groupIds)->delete();
            }

            // Any incomplete monthly records without a group are still owned by
            // this year and are removed by the parent FK cascade.
            $lockedYear->delete();

            return $yearNumber;
        });

        \App\Services\ActivityLogger::log(
            'year_deleted',
            "Tahun operasional {$deleted} beserta workspace bulanannya dihapus.",
            null,
            ['year' => $deleted, 'resource_type' => 'OperationalYear'],
            $user
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Workspace tahun {$deleted} berhasil dihapus.",
                'data' => ['year' => $deleted],
            ]);
        }

        return redirect()->route('dashboard')->with('success', "Workspace tahun {$deleted} berhasil dihapus.");
    }
}
