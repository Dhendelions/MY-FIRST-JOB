<?php

namespace App\Services;

use App\Models\OperationalYear;
use App\Models\User;

class DashboardKpiService
{
    public function __construct(
        private CompanyAnalyticsService $analyticsService,
        private CompanyUserStatisticsService $userStatisticsService
    ) {
    }

    /**
     * Build the 4 executive Owner-only KPI cards from live database records:
     * 1. Omzet Tahun Ini (Analisa/Margin/Rank -> Rank!C2 = Margin!T16)
     * 2. Total Pengeluaran Tahun Ini (Analisa RM + Cost!X22 + Payroll non-double-counted)
     * 3. Laba Tahun Ini (Analisa Rank!C7 = Gross Margin - Cost - Payroll)
     * 4. Rekan Tim Aktif (Users table: active non-Owner team accounts)
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException When caller is not an active Owner
     */
    public function getOwnerDashboardKpis(User $viewer, ?int $requestedYear = null): array
    {
        $viewer->refresh();
        abort_unless(
            $viewer->isOwner() && $viewer->isActive(),
            403,
            'Akses ditolak: Ringkasan KPI eksekutif hanya dapat diakses oleh Owner aktif.'
        );

        $targetYear = $this->resolveCurrentOperationalYear($requestedYear);

        $userStats = $this->userStatisticsService->getSummary();
        $activeTeamCount = $userStats['active'];

        if (!$targetYear) {
            return [
                'target_year' => (int) date('Y'),
                'has_operational_year' => false,
                'period_label' => 'Tahun ' . date('Y') . ' (Belum diinisialisasi)',
                'omzet' => [
                    'value' => 0.0,
                    'formatted' => 'Rp 0',
                    'has_data' => false,
                    'status_text' => 'Belum ada tahun operasional',
                    'source' => 'Modul Analisa (Rank / Margin)',
                ],
                'pengeluaran' => [
                    'value' => 0.0,
                    'formatted' => 'Rp 0',
                    'raw_materials' => 0.0,
                    'operational_cost' => 0.0,
                    'payroll' => 0.0,
                    'has_data' => false,
                    'status_text' => 'Belum ada pengeluaran',
                    'source' => 'Modul Analisa & Cost',
                ],
                'laba' => [
                    'value' => null,
                    'formatted' => 'Belum tersedia',
                    'has_data' => false,
                    'is_negative' => false,
                    'status_text' => 'Menunggu data Analisa & Cost',
                    'source' => 'Modul Analisa (Margin − Cost − Payroll)',
                ],
                'rekan_tim' => [
                    'count' => $activeTeamCount,
                    'formatted' => number_format($activeTeamCount, 0, ',', '.') . ' Orang',
                    'source' => 'Manajemen Pengguna (Akun Aktif)',
                ],
            ];
        }

        $metrics = $this->analyticsService->calculateYearMetrics($targetYear, null);
        $fin = $metrics['financial_summary'] ?? [];
        $costComp = $metrics['cost_composition'] ?? [];
        $hasData = (bool) ($metrics['has_data'] ?? false);

        $omzet = (float) ($fin['total_omset'] ?? 0.0);
        $rawMaterials = (float) ($costComp['raw_materials'] ?? ($fin['total_rm'] ?? 0.0));
        $operationalCost = (float) ($costComp['operational_cost'] ?? ($fin['total_cost'] ?? 0.0));
        $payrollExpense = (float) ($costComp['payroll'] ?? ($fin['total_payroll'] ?? 0.0));
        $mealAllowance = (float) ($costComp['meal_allowance'] ?? ($fin['total_meal_allowance'] ?? 0.0));
        $totalPengeluaran = (float) ($costComp['total'] ?? ($rawMaterials + $operationalCost + $payrollExpense + $mealAllowance));
        $laba = (float) ($fin['total_nett'] ?? 0.0);

        $hasLabaCalculation = $hasData && (
            abs($omzet) > 0.0001
            || abs((float) ($fin['total_margin'] ?? 0.0)) > 0.0001
            || abs($operationalCost) > 0.0001
            || abs($payrollExpense) > 0.0001
            || abs($mealAllowance) > 0.0001
        );

        $labaFormatted = 'Belum tersedia';
        if ($hasLabaCalculation) {
            $absFormatted = 'Rp ' . number_format(abs($laba), 0, ',', '.');
            $labaFormatted = $laba < -0.004 ? '-' . $absFormatted : $absFormatted;
        }

        $periodLabel = 'Tahun Operasional ' . $targetYear->year . ($targetYear->is_archived ? ' (Diarsipkan)' : '');

        return [
            'target_year' => (int) $targetYear->year,
            'has_operational_year' => true,
            'period_label' => $periodLabel,
            'omzet' => [
                'value' => $omzet,
                'formatted' => 'Rp ' . number_format($omzet, 0, ',', '.'),
                'has_data' => abs($omzet) > 0.0001,
                'status_text' => abs($omzet) > 0.0001 ? 'Realisasi pendapatan berjalan' : 'Belum ada omzet tercatat',
                'source' => 'Modul Analisa (Rank!C2 / Margin!T16)',
            ],
            'pengeluaran' => [
                'value' => $totalPengeluaran,
                'formatted' => 'Rp ' . number_format($totalPengeluaran, 0, ',', '.'),
                'raw_materials' => $rawMaterials,
                'operational_cost' => $operationalCost,
                'payroll' => $payrollExpense,
                'has_data' => abs($totalPengeluaran) > 0.0001,
                'status_text' => abs($totalPengeluaran) > 0.0001
                    ? 'RM: Rp ' . number_format($rawMaterials, 0, ',', '.') . ' • Cost: Rp ' . number_format($operationalCost, 0, ',', '.') . ' • Payroll: Rp ' . number_format($payrollExpense, 0, ',', '.')
                    : 'Belum ada pengeluaran tercatat',
                'source' => 'Modul Analisa (RM), Cost!X22 & Payroll',
            ],
            'laba' => [
                'value' => $hasLabaCalculation ? $laba : null,
                'formatted' => $labaFormatted,
                'has_data' => $hasLabaCalculation,
                'is_negative' => $hasLabaCalculation && $laba < -0.004,
                'status_text' => $hasLabaCalculation
                    ? 'Margin (' . number_format((float) ($fin['margin_pct'] ?? 0), 1, ',', '.') . '%) − Cost − Payroll'
                    : 'Belum tersedia untuk tahun ini',
                'source' => 'Modul Analisa (Rank!C7 = Margin − Cost − Payroll)',
            ],
            'rekan_tim' => [
                'count' => $activeTeamCount,
                'formatted' => number_format($activeTeamCount, 0, ',', '.') . ' Orang',
                'status_text' => $activeTeamCount > 0 ? 'Seluruh akun aktif (Owner & Tim)' : 'Belum ada akun aktif',
                'source' => 'Manajemen Pengguna (Akun Aktif)',
            ],
        ];
    }

    private function resolveCurrentOperationalYear(?int $requestedYear = null): ?OperationalYear
    {
        $years = OperationalYear::query()
            ->orderByDesc('year')
            ->get(['id', 'year', 'is_active', 'is_archived']);

        if ($years->isEmpty()) {
            return null;
        }

        if ($requestedYear !== null) {
            return $years->firstWhere('year', $requestedYear);
        }

        $calendarYear = (int) date('Y');
        $matchingActive = $years->first(fn (OperationalYear $y) => (int) $y->year === $calendarYear && !$y->is_archived);
        if ($matchingActive) {
            return $matchingActive;
        }

        return $years->firstWhere('is_archived', false) ?? $years->first();
    }
}
