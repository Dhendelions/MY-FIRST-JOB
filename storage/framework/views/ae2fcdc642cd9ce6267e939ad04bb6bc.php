<?php $__env->startSection('content'); ?>
<?php
    $monthOptions = $monthOptions ?? [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $selectedMonth = $selectedMonth ?? null;
    $activeMonthText = $selectedMonth ? ($monthOptions[$selectedMonth] ?? 'Bulan ' . $selectedMonth) : 'Semua Bulan';
    $scopeLabel = $selectedMonth
        ? ($monthOptions[$selectedMonth] ?? 'Bulan ' . $selectedMonth) . ' ' . ($selectedYear?->year ?? '')
        : 'Setahun Penuh ' . ($selectedYear?->year ?? '');
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. Header -->
    <div class="space-y-1">
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Analitik Perusahaan</h1>
        <p class="text-xs sm:text-sm text-slate-500">
            Ringkasan performa keuangan konsolidasi, produksi Analisa, penggajian Payroll, pengeluaran Uang Makan, dan komparasi tahunan.
        </p>
    </div>

    <!-- 2. Pill / Segmented Tab Navigation (6 Tabs) -->
    <div class="bg-white p-1.5 rounded-xl border border-slate-200/60 shadow-2xs overflow-x-auto">
        <nav class="flex items-center gap-1 min-w-max" aria-label="Navigasi Tab Analitik">
            <?php
                $tabDefs = [
                    'overview' => [
                        'label' => '1. Ringkasan',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_filter(['tab' => 'overview', 'year' => $selectedYear?->year, 'month' => $selectedMonth])),
                    ],
                    'financial' => [
                        'label' => '2. Analitik Keuangan',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_filter(['tab' => 'financial', 'year' => $selectedYear?->year, 'month' => $selectedMonth])),
                    ],
                    'operational' => [
                        'label' => '3. Analitik Operasional',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_filter(['tab' => 'operational', 'year' => $selectedYear?->year, 'month' => $selectedMonth])),
                    ],
                    'payroll' => [
                        'label' => '4. Analitik Payroll',
                        'activeClass' => 'bg-emerald-700 text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/70',
                        'url' => route('company.analytics', array_filter(['tab' => 'payroll', 'year' => $selectedYear?->year, 'month' => $selectedMonth])),
                    ],
                    'meal_allowance' => [
                        'label' => '5. Uang Makan',
                        'activeClass' => 'bg-amber-700 text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-amber-800 hover:bg-amber-50/70',
                        'url' => route('company.analytics', array_filter(['tab' => 'meal_allowance', 'year' => $selectedYear?->year, 'month' => $selectedMonth])),
                    ],
                    'comparison' => [
                        'label' => '6. Komparasi Tahunan',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', ['tab' => 'comparison']),
                    ],
                ];
            ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tabDefs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tabKey => $tabMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($tabKey === 'payroll' && !$user->isOwner()): ?>
                    <?php continue; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <a href="<?php echo e($tabMeta['url']); ?>"
                   class="px-3.5 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition-all <?php echo e($activeTab === $tabKey ? $tabMeta['activeClass'] : $tabMeta['idleClass']); ?>">
                    <?php echo e($tabMeta['label']); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </nav>
    </div>

    <!-- 3. Unified Filter Bar (Tahun & Bulan) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab !== 'comparison'): ?>
        <div class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Tahun Operasional</span>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $allYears; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('company.analytics', array_filter(['tab' => $activeTab, 'year' => $y->year, 'month' => $selectedMonth]))); ?>"
                               class="px-3 py-1.5 rounded-lg font-bold text-xs tabular-nums transition-all inline-flex items-center gap-1.5 <?php echo e(($selectedYear && $selectedYear->id === $y->id) ? 'bg-[#142B4A] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/80 hover:text-slate-900'); ?>">
                                <span><?php echo e($y->year); ?></span>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($y->is_archived): ?>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded font-semibold <?php echo e(($selectedYear && $selectedYear->id === $y->id) ? 'bg-amber-400/20 text-amber-200' : 'bg-amber-100 text-amber-700'); ?>">Arsip</span>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear): ?>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-full font-bold text-[10px] uppercase <?php echo e($selectedYear->is_archived ? 'bg-amber-50 text-amber-700 border border-amber-200/80' : 'bg-emerald-50 text-emerald-700 border border-emerald-200/80'); ?>">
                            <?php echo e($selectedYear->is_archived ? 'Arsip' : 'Aktif'); ?>

                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold tabular-nums">
                            Aktif: <?php echo e($selectedYear->year); ?> • <?php echo e($activeMonthText); ?>

                        </span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedMonth !== null): ?>
                            <a href="<?php echo e(route('company.analytics', ['tab' => $activeTab, 'year' => $selectedYear->year])); ?>"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-slate-900 font-semibold transition-colors">
                                Reset ke Semua Bulan
                            </a>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear): ?>
                <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-slate-100">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Filter Bulan</span>
                    <a href="<?php echo e(route('company.analytics', ['tab' => $activeTab, 'year' => $selectedYear->year])); ?>"
                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all <?php echo e($selectedMonth === null ? 'bg-[#142B4A] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'); ?>">
                        Semua Bulan
                    </a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mNum => $mLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('company.analytics', ['tab' => $activeTab, 'year' => $selectedYear->year, 'month' => $mNum])); ?>"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-all <?php echo e($selectedMonth === $mNum ? 'bg-[#142B4A] text-white shadow-2xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border border-slate-200/70'); ?>">
                            <?php echo e(substr($mLabel, 0, 3)); ?>

                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 1: RINGKASAN (OVERVIEW) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'overview'): ?>
        <?php
            $fin = $overviewData['financial_summary'];
            $ops = $overviewData['operational_summary'];
            $pay = $overviewData['payroll_overview'] ?? [];
            $mealOv = $overviewData['meal_allowance_overview'] ?? [];
            $monthly = $overviewData['monthly_breakdown'];
            $hasData = collect($monthly)->contains('has_data', true);
            $nettVal = (float) ($fin['total_nett'] ?? 0);
            $nettFormatted = ($nettVal < -0.004 ? '-Rp ' : 'Rp ') . number_format(abs($nettVal), 0, ',', '.');
        ?>

        <!-- KPI Strip Utama (4 Kolom Responsif) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Total Omzet (Revenue)</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold font-mono">IDR</span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_omset'], 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500">
                    Realisasi penjualan bruto dari Analisa/Rank
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Gross Margin</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-bold font-mono tabular-nums">
                        <?php echo e($fin['margin_pct']); ?>%
                    </span>
                </div>
                <div class="text-2xl font-black text-emerald-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_margin'], 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500">
                    Omzet dikurangi beban bahan baku (RM)
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Total Biaya Operasional</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/80 text-[10px] font-bold font-mono">OPS</span>
                </div>
                <div class="text-2xl font-black text-amber-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_cost'], 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500">
                    Kemasan, kimia, listrik, es &amp; utilitas (non-gaji)
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2"
                 title="Laba Bersih Konsolidasi dihitung dari Gross Margin dikurangi Biaya Operasional Analisa, Beban Payroll Tercatat, dan Pengeluaran Uang Makan secara terpisah untuk mencegah double counting.">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Laba Bersih Konsolidasi</span>
                    <span class="px-2 py-0.5 rounded-full <?php echo e($nettVal < 0 ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-teal-50 text-teal-700 border border-teal-200/80'); ?> text-[10px] font-bold font-mono tabular-nums">
                        <?php echo e($fin['net_profit_margin_pct']); ?>%
                    </span>
                </div>
                <div class="text-2xl font-black <?php echo e($nettVal < 0 ? 'text-slate-700' : 'text-[#142B4A]'); ?> font-mono tabular-nums">
                    <?php echo e($nettFormatted); ?>

                </div>
                <p class="text-[11px] text-slate-500 leading-snug">
                    Gross Margin − Biaya Ops − Payroll − Uang Makan <span class="text-slate-400">(terpisah, anti-double counting)</span>
                </p>
            </div>
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isOwner() && !empty($pay)): ?>
            <!-- Section Payroll (Consistent Corporate Emerald Styling) -->
            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-center text-emerald-700 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">Performa Penggajian &amp; SDM (Payroll) — <?php echo e($scopeLabel); ?></h3>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[10px] font-bold uppercase">
                                    Modul Payroll
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Terpisah dari biaya operasional Analisa untuk mencegah penghitungan ganda</p>
                        </div>
                    </div>
                    <a href="<?php echo e(route('company.analytics', array_filter(['tab' => 'payroll', 'year' => $selectedYear?->year, 'month' => $selectedMonth]))); ?>"
                       class="px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-2xs shrink-0 self-start sm:self-center whitespace-nowrap">
                        Buka Analitik Payroll →
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
                    <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/70 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Total Biaya Payroll</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-emerald-200/80 text-[10px] font-mono">Tercatat</span>
                        </div>
                        <div class="text-xl font-black text-emerald-900 font-mono tabular-nums">
                            Rp <?php echo e(number_format($pay['total_payroll_cost'] ?? 0, 0, ',', '.')); ?>

                        </div>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-600 tabular-nums">
                            <span>Reguler: Rp <?php echo e(number_format($pay['regular_payroll_total'] ?? 0, 0, ',', '.')); ?></span>
                            <span>•</span>
                            <span>Borongan: Rp <?php echo e(number_format($pay['borongan_total'] ?? 0, 0, ',', '.')); ?></span>
                            <span>•</span>
                            <span>THR: Rp <?php echo e(number_format($pay['thr_total'] ?? 0, 0, ',', '.')); ?></span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/70 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Jumlah Karyawan</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-emerald-200/80 text-[10px] font-mono">SDM</span>
                        </div>
                        <div class="text-xl font-black text-slate-900 font-mono tabular-nums">
                            <?php echo e(number_format($pay['employee_count'] ?? 0, 0, ',', '.')); ?> <span class="text-xs font-sans font-semibold text-slate-500">Karyawan Periode</span>
                        </div>
                        <div class="text-[11px] text-slate-600 tabular-nums">
                            Master aktif terdaftar: <strong><?php echo e($pay['active_master_employees'] ?? 0); ?></strong> • Rata-rata kompensasi: <span class="font-mono">Rp <?php echo e(number_format($pay['average_compensation'] ?? 0, 0, ',', '.')); ?></span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/70 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Status Penggajian</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-emerald-200/80 text-emerald-700 font-mono text-[10px] tabular-nums">
                                <?php echo e($pay['payment_completion_pct'] ?? 0); ?>% Terbayar
                            </span>
                        </div>
                        <div class="text-sm font-bold text-slate-800 font-mono tabular-nums">
                            Terbayar: <span class="text-emerald-700">Rp <?php echo e(number_format($pay['total_payroll_paid'] ?? 0, 0, ',', '.')); ?></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] tabular-nums">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100/80 text-emerald-800 border border-emerald-200 font-semibold">Paid: <?php echo e($pay['paid_records_count'] ?? 0); ?></span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100/80 text-amber-800 border border-amber-200 font-semibold">Pending: <?php echo e($pay['pending_records_count'] ?? 0); ?></span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-semibold">Unpaid: <?php echo e($pay['unpaid_records_count'] ?? 0); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <!-- NEW: Ringkasan Uang Makan (Consistent Amber/Slate Identity) -->
        <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/80 flex items-center justify-center text-amber-700 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">Ringkasan Uang Makan — <?php echo e($scopeLabel); ?></h3>
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-700 text-[10px] font-bold uppercase">
                                Modul Uang Makan
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Tercatat terpisah dari biaya operasional Analisa &amp; gaji pokok untuk mencegah penghitungan ganda.</p>
                    </div>
                </div>
                <a href="<?php echo e(route('company.analytics', array_filter(['tab' => 'meal_allowance', 'year' => $selectedYear?->year, 'month' => $selectedMonth]))); ?>"
                   class="px-3.5 py-2 rounded-lg bg-white border border-amber-300 text-amber-800 hover:bg-amber-50 text-xs font-bold transition-all shadow-2xs shrink-0 self-start sm:self-center whitespace-nowrap">
                    Buka Analitik Uang Makan →
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
                <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-amber-800">Total Pengeluaran Uang Makan</span>
                    <div class="text-xl font-black text-amber-900 font-mono tabular-nums">
                        Rp <?php echo e(number_format($mealOv['total_amount'] ?? 0, 0, ',', '.')); ?>

                    </div>
                    <p class="text-[11px] text-slate-600 tabular-nums">
                        <?php echo e(($mealOv['has_data'] ?? false) ? ($mealOv['active_months_count'] ?? 0) . ' bulan memiliki catatan' : 'Belum ada catatan tercatat'); ?>

                    </p>
                </div>

                <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-amber-800">Rata-rata per Bulan</span>
                    <div class="text-xl font-black text-slate-900 font-mono tabular-nums">
                        Rp <?php echo e(number_format($mealOv['average_per_month'] ?? 0, 0, ',', '.')); ?>

                    </div>
                    <p class="text-[11px] text-slate-600 tabular-nums">
                        <?php echo e($selectedMonth ? 'Nominal periode bulan terpilih' : 'Rata-rata dari bulan yang tercatat'); ?>

                    </p>
                </div>

                <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-amber-800">Bulan Tertinggi / Terendah</span>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($mealOv['highest_month'])): ?>
                        <div class="text-sm font-extrabold text-slate-900 tabular-nums">
                            <?php echo e($mealOv['highest_month']['name']); ?>: <span class="font-mono text-amber-800">Rp <?php echo e(number_format($mealOv['highest_month']['total'], 0, ',', '.')); ?></span>
                        </div>
                        <p class="text-[11px] text-slate-600 tabular-nums">
                            Terendah: <?php echo e($mealOv['lowest_month']['name'] ?? '-'); ?> (Rp <?php echo e(number_format($mealOv['lowest_month']['total'] ?? 0, 0, ',', '.')); ?>)
                        </p>
                    <?php else: ?>
                        <div class="text-sm font-bold text-slate-500 font-mono">Rp 0 — Belum ada data</div>
                        <p class="text-[11px] text-slate-500">Menunggu transaksi Uang Makan</p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-amber-800">Transaksi &amp; Hari Tercatat</span>
                    <div class="text-xl font-black text-slate-900 font-mono tabular-nums">
                        <?php echo e(number_format($mealOv['total_entries_count'] ?? 0, 0, ',', '.')); ?> <span class="text-xs font-sans font-semibold text-slate-500">Item</span>
                    </div>
                    <p class="text-[11px] text-slate-600 tabular-nums">
                        <?php echo e(number_format($mealOv['total_active_days'] ?? 0, 0, ',', '.')); ?> tanggal tercatat
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($mealOv['total_quantity_kg'] ?? 0) > 0): ?>
                            • <?php echo e(number_format($mealOv['total_quantity_kg'], 1, ',', '.')); ?> Kg/Unit
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </p>
                </div>
            </div>
        </div>

        
        <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-5">
            <div class="pb-4 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Indikator Produksi &amp; Rendemen (<?php echo e($scopeLabel); ?>)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Data agregasi operasional murni dari lembar kerja Analisa</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
                <div class="h-full p-4 rounded-xl bg-slate-50/80 border border-slate-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-slate-500">Total Raw Material</span>
                    <div class="text-xl font-black text-slate-800 font-mono tabular-nums">
                        <?php echo e(number_format($ops['total_rm_kg'], 1, ',', '.')); ?> <span class="text-xs font-sans font-semibold text-slate-500">Kg</span>
                    </div>
                    <p class="text-[11px] text-slate-500">Bahan baku ikan/udang masuk (satuan Kg)</p>
                </div>

                <div class="h-full p-4 rounded-xl bg-slate-50/80 border border-slate-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-slate-500">Hasil Fillet</span>
                    <div class="text-xl font-black text-slate-800 font-mono tabular-nums">
                        <?php echo e(number_format($ops['total_fillet_kg'], 1, ',', '.')); ?> <span class="text-xs font-sans font-semibold text-slate-500">Kg</span>
                    </div>
                    <p class="text-[11px] text-slate-500 tabular-nums">Rendemen fillet: <strong><?php echo e($ops['rendemen_fillet_pct']); ?>%</strong> dari bahan baku</p>
                </div>

                <div class="h-full p-4 rounded-xl bg-slate-50/80 border border-slate-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-slate-500">Finished Goods</span>
                    <div class="text-xl font-black text-slate-800 font-mono tabular-nums">
                        <?php echo e(number_format($ops['total_finished_goods_kg'], 1, ',', '.')); ?> <span class="text-xs font-sans font-semibold text-slate-500">Kg</span>
                    </div>
                    <p class="text-[11px] text-slate-500">Produk akhir siap edar/ekspor (satuan Kg)</p>
                </div>

                <div class="h-full p-4 rounded-xl bg-slate-50/80 border border-slate-200/70 flex flex-col justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase text-slate-500">Total Rendemen</span>
                    <div class="text-xl font-black text-teal-700 font-mono tabular-nums">
                        <?php echo e($ops['total_rendemen_pct']); ?><span class="text-xs font-sans font-semibold text-teal-600">%</span>
                    </div>
                    <p class="text-[11px] text-slate-500">Rasio total output produksi terhadap input RM</p>
                </div>
            </div>
        </div>

        <!-- Monthly Performance Table -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-3 flex-wrap">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Performa Bulanan (<?php echo e($scopeLabel); ?>)</h3>
                    <p class="text-xs text-slate-500">Rincian omzet, bahan baku, biaya operasional, payroll, uang makan, dan laba bersih per bulan</p>
                </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$hasData): ?>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-medium">
                        Belum Ada Transaksi Tercatat
                    </span>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3.5">Bulan</th>
                            <th class="px-4 py-3.5 text-right">Omzet (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Bahan Baku / RM (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Gross Margin (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Biaya Ops (Rp)</th>
                            <th class="px-4 py-3.5 text-right text-emerald-700">Payroll (Rp)</th>
                            <th class="px-4 py-3.5 text-right text-amber-700">Uang Makan (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono tabular-nums">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthly; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5 font-sans font-bold text-slate-800"><?php echo e($m['name']); ?></td>
                                <td class="px-4 py-3.5 text-right text-slate-700"><?php echo e($m['financial']['omset'] > 0 ? number_format($m['financial']['omset'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3.5 text-right text-slate-600"><?php echo e($m['financial']['rm'] > 0 ? number_format($m['financial']['rm'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3.5 text-right font-bold text-emerald-700"><?php echo e($m['financial']['margin'] > 0 ? number_format($m['financial']['margin'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3.5 text-right text-amber-700"><?php echo e($m['financial']['cost'] > 0 ? number_format($m['financial']['cost'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3.5 text-right font-semibold text-emerald-700"><?php echo e($m['financial']['payroll'] > 0 ? number_format($m['financial']['payroll'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3.5 text-right font-semibold text-amber-700"><?php echo e(($m['financial']['meal_allowance'] ?? 0) > 0 ? number_format($m['financial']['meal_allowance'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3.5 text-right font-black <?php echo e($m['financial']['nett'] < 0 ? 'text-slate-700' : 'text-[#142B4A]'); ?>">
                                    <?php echo e(($m['financial']['nett'] != 0) ? number_format($m['financial']['nett'], 0, ',', '.') : '-'); ?>

                                </td>
                                <td class="px-4 py-3.5 text-center font-sans">
                                    <a href="<?php echo e(route('group.workspace', $m['group_id'])); ?>" class="text-[#142B4A] hover:underline font-bold">
                                        Buka Ruang Kerja
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 2: ANALITIK KEUANGAN -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'financial'): ?>
        <?php
            $fin = $financialData['financial_summary'] ?? [];
            $monthly = $financialData['monthly_breakdown'] ?? [];
        ?>

        <!-- Consolidated Recognition & Anti-Double-Counting Notice -->
        <div class="bg-white border border-slate-200/60 shadow-2xs rounded-xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#142B4A] text-white text-[10px] font-bold uppercase tracking-wider">
                        Aturan Pengakuan Keuangan Konsolidasi
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold uppercase">
                        Anti-Double-Counting Aktif
                    </span>
                </div>
                <p class="text-sm font-bold text-slate-900">
                    Laba Bersih Konsolidasi = Gross Margin − Biaya Operasional (Analisa Cost) − Payroll Tercatat − Uang Makan
                </p>
                <p class="text-xs text-slate-500">
                    Lembar kerja <strong>Cost Analisa</strong> hanya memuat biaya produksi/kemasan/utilitas. Modul <strong>Payroll</strong> dan <strong>Uang Makan</strong> dicatat pada tabel masing-masing dan dipotong terpisah agar tidak terjadi penghitungan ganda.
                </p>
            </div>
            <div class="shrink-0 bg-slate-50 rounded-xl border border-slate-200/80 px-4 py-3 text-xs space-y-1">
                <div class="text-slate-500">Laba Bersih Berbasis Kas (Payroll Terbayar):</div>
                <div class="text-base font-black text-emerald-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_nett_cash'] ?? 0, 0, ',', '.')); ?>

                </div>
            </div>
        </div>

        <!-- Separated Operational vs Payroll vs Uang Makan Breakdown Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Bahan Baku (RM Analisa)</span>
                <div class="text-2xl font-black text-slate-800 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_rm'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-xs text-slate-500">Pengadaan bahan baku langsung dari lembar Margin</p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Biaya Produksi &amp; Ops</span>
                <div class="text-2xl font-black text-amber-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_cost'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-xs text-slate-500">Kemasan, listrik, air, es, transport &amp; sewa (non-gaji)</p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Beban Payroll Tercatat</span>
                <div class="text-2xl font-black text-emerald-800 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_payroll'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-xs text-slate-500 tabular-nums">
                    Terbayar: Rp <?php echo e(number_format($fin['total_payroll_paid'] ?? 0, 0, ',', '.')); ?> • Sisa: Rp <?php echo e(number_format($fin['total_payroll_unpaid'] ?? 0, 0, ',', '.')); ?>

                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Pengeluaran Uang Makan</span>
                <div class="text-2xl font-black text-amber-800 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_meal_allowance'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-xs text-slate-500">Dicatat terpisah dari biaya operasional &amp; payroll</p>
            </div>
        </div>

        <!-- Consolidated Monthly Financial Ledger Table -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Buku Besar Finansial Konsolidasi (<?php echo e($scopeLabel); ?>)</h3>
                    <p class="text-xs text-slate-500">Memisahkan biaya produksi Analisa, beban Payroll tercatat vs terbayar, serta Uang Makan</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase <?php echo e(($financialData['is_archived'] ?? false) ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'); ?>">
                    <?php echo e(($financialData['is_archived'] ?? false) ? 'Tahun Diarsipkan' : 'Tahun Aktif'); ?>

                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono tabular-nums">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Bulan</th>
                            <th class="px-4 py-3 text-right">Omzet (Rp)</th>
                            <th class="px-4 py-3 text-right">RM (Rp)</th>
                            <th class="px-4 py-3 text-right">Gross Margin (Rp)</th>
                            <th class="px-4 py-3 text-right">Biaya Ops (Rp)</th>
                            <th class="px-4 py-3 text-right text-emerald-700">Payroll Tercatat</th>
                            <th class="px-4 py-3 text-right text-teal-700">Payroll Terbayar</th>
                            <th class="px-4 py-3 text-right text-amber-700">Uang Makan</th>
                            <th class="px-4 py-3 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3 text-right">Saldo Kas/Bank</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthly; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 font-sans font-bold text-slate-800"><?php echo e($m['name']); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($m['financial']['omset'] > 0 ? number_format($m['financial']['omset'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-slate-600"><?php echo e($m['financial']['rm'] > 0 ? number_format($m['financial']['rm'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700"><?php echo e($m['financial']['margin'] > 0 ? number_format($m['financial']['margin'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-amber-700"><?php echo e($m['financial']['cost'] > 0 ? number_format($m['financial']['cost'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-emerald-700 font-semibold"><?php echo e($m['financial']['payroll'] > 0 ? number_format($m['financial']['payroll'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-teal-700"><?php echo e($m['financial']['payroll_paid'] > 0 ? number_format($m['financial']['payroll_paid'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-amber-700"><?php echo e(($m['financial']['meal_allowance'] ?? 0) > 0 ? number_format($m['financial']['meal_allowance'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right font-black <?php echo e($m['financial']['nett'] < 0 ? 'text-slate-700' : 'text-[#142B4A]'); ?>">
                                    <?php echo e($m['financial']['nett'] != 0 ? number_format($m['financial']['nett'], 0, ',', '.') : '-'); ?>

                                </td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($m['financial']['bank'] > 0 ? number_format($m['financial']['bank'], 0, ',', '.') : '-'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                    <tfoot class="bg-slate-100/80 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td class="px-4 py-3.5 font-sans">TOTAL <?php echo e($selectedMonth ? strtoupper($monthOptions[$selectedMonth] ?? '') : 'TAHUNAN'); ?></td>
                            <td class="px-4 py-3.5 text-right"><?php echo e(number_format($fin['total_omset'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right"><?php echo e(number_format($fin['total_rm'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-emerald-700"><?php echo e(number_format($fin['total_margin'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-amber-700"><?php echo e(number_format($fin['total_cost'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-emerald-800"><?php echo e(number_format($fin['total_payroll'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-teal-700"><?php echo e(number_format($fin['total_payroll_paid'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-amber-800"><?php echo e(number_format($fin['total_meal_allowance'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-[#142B4A]"><?php echo e(number_format($fin['total_nett'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right"><?php echo e(number_format($fin['total_bank'] ?? 0, 0, ',', '.')); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 3: ANALITIK OPERASIONAL (PRESERVED UNCHANGED) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'operational'): ?>
        <?php
            $ops = $operationalData['operational_summary'] ?? [];
            $utils = $operationalData['utilities_and_supplies'] ?? [];
        ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-stretch">
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Input Bahan Baku (Raw Material)</span>
                <div class="text-2xl font-black text-slate-800 font-mono tabular-nums">
                    <?php echo e(number_format($ops['total_rm_kg'] ?? 0, 1, ',', '.')); ?> <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500">Volume total ikan/udang yang diproses pada periode ini</p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Hasil Fillet &amp; Rendemen</span>
                <div class="text-2xl font-black text-emerald-700 font-mono tabular-nums">
                    <?php echo e(number_format($ops['total_fillet_kg'] ?? 0, 1, ',', '.')); ?> <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500 tabular-nums">Rasio fillet terhadap bahan baku: <strong><?php echo e($ops['rendemen_fillet_pct'] ?? 0); ?>%</strong></p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Finished Goods Siap Jual</span>
                <div class="text-2xl font-black text-[#142B4A] font-mono tabular-nums">
                    <?php echo e(number_format($ops['total_finished_goods_kg'] ?? 0, 1, ',', '.')); ?> <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500 tabular-nums">Total rendemen keseluruhan: <strong><?php echo e($ops['total_rendemen_pct'] ?? 0); ?>%</strong></p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
            <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Rincian Pengeluaran Bahan Pendukung &amp; Utilitas</h3>
                    <p class="text-xs text-slate-500">Diringkas dari lembar kerja Cost dan Pendukung</p>
                </div>
                <span class="text-xs font-mono text-slate-400"><?php echo e($scopeLabel); ?></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 text-xs font-mono tabular-nums">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Master Carton (MC)</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['packaging_mc'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Polybag (PB)</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['packaging_pb'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Chemicals</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['chemicals'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Listrik / PLN</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['listrik'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Air &amp; Es</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format(($utils['air'] ?? 0) + ($utils['es'] ?? 0), 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Solar / BBM</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['solar'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Transportasi</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['transport'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Cold Storage</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['cold_storage'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Sewa / Fasilitas</span>
                    <div class="font-bold text-slate-800">Rp <?php echo e(number_format($utils['sewa'] ?? 0, 0, ',', '.')); ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 4: ANALITIK PAYROLL (STRICTLY OWNER ONLY) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'payroll' && $user->isOwner()): ?>
        <?php
            $pSum = $payrollData['summary'] ?? [];
            $pCharts = $payrollData['charts'] ?? [];
            $pTables = $payrollData['tables'] ?? [];
            $trends = $pCharts['monthly_payroll_trends'] ?? [];
            $dist = $pCharts['cost_distribution'] ?? [];
            $comp = $pCharts['compensation_composition'] ?? ['by_group' => [], 'by_component' => []];
            $empTrends = $pCharts['employee_count_trends'] ?? [];
            $empSummary = $pTables['employee_summary'] ?? [];
            $payStatus = $pTables['payment_status'] ?? [];
            $monthlyRecap = $pTables['monthly_recap'] ?? [];

            $maxTrendCost = max(1.0, (float) collect($trends)->max('total_cost'));
            $maxEmpTrend = max(1, (int) collect($empTrends)->max('total_employees'));
            $groupTotal = max(1.0, (float) collect($comp['by_group'] ?? [])->sum('amount'));
        ?>

        <!-- 6 Payroll KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-emerald-700 font-bold uppercase tracking-wider">
                    <span>Total Biaya Payroll</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-mono text-[10px] tabular-nums">
                        <?php echo e($pSum['payment_completion_pct'] ?? 0); ?>% Terbayar
                    </span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_payroll_cost'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Terbayar: <strong class="text-emerald-700">Rp <?php echo e(number_format($pSum['total_payroll_paid'] ?? 0, 0, ',', '.')); ?></strong> • Belum: <strong class="text-amber-700">Rp <?php echo e(number_format($pSum['total_payroll_unpaid'] ?? 0, 0, ',', '.')); ?></strong>
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Jumlah Karyawan</span>
                    <span class="text-emerald-700 font-mono">SDM</span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                    <?php echo e(number_format($pSum['employee_count'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Karyawan unik dalam periode • Master aktif: <?php echo e($pSum['active_master_employees'] ?? 0); ?>

                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Rata-Rata Gaji (Net)</span>
                    <span class="text-[#142B4A] font-mono">AVG</span>
                </div>
                <div class="text-2xl font-black text-[#142B4A] font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['average_salary'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Rata-rata gaji pokok: Rp <?php echo e(number_format($pSum['average_base_salary'] ?? 0, 0, ',', '.')); ?>

                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Total Bonus</span>
                    <span class="text-teal-700 font-mono">BONUS</span>
                </div>
                <div class="text-2xl font-black text-teal-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_bonuses'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Tunjangan tugas (Bongkar/Muat/Lembur/OT): Rp <?php echo e(number_format($pSum['total_duties'] ?? 0, 0, ',', '.')); ?>

                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Total Potongan Absensi</span>
                    <span class="text-slate-600 font-mono">POTONGAN</span>
                </div>
                <div class="text-2xl font-black text-slate-800 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_attendance_deductions'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500">
                    Akumulasi pengurangan ketidakhadiran karyawan
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Total THR</span>
                    <span class="text-emerald-700 font-mono">THR</span>
                </div>
                <div class="text-2xl font-black text-emerald-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_thr'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    THR Terbayar: Rp <?php echo e(number_format($pSum['thr_paid'] ?? 0, 0, ',', '.')); ?> • Belum: Rp <?php echo e(number_format($pSum['thr_unpaid'] ?? 0, 0, ',', '.')); ?>

                </p>
            </div>
        </div>

        <!-- 4 Visualizations -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">1. Tren Payroll Bulanan (<?php echo e($payrollData['year']); ?>)</h3>
                        <p class="text-xs text-slate-500">Perbandingan total biaya tercatat vs payroll yang sudah terbayar</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#142B4A] inline-block"></span> Tercatat</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500 inline-block"></span> Terbayar</span>
                    </div>
                </div>
                <div class="h-52 flex items-end gap-1.5 pt-4 border-b border-slate-200 px-1">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $trends; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $hCost = $maxTrendCost > 0 ? round(($pt['total_cost'] / $maxTrendCost) * 100, 1) : 0;
                            $hPaid = $maxTrendCost > 0 ? round(($pt['total_paid'] / $maxTrendCost) * 100, 1) : 0;
                        ?>
                        <div class="flex-1 flex flex-col items-center gap-1 group h-full justify-end" title="<?php echo e($pt['name']); ?>: Tercatat Rp <?php echo e(number_format($pt['total_cost'], 0, ',', '.')); ?> | Terbayar Rp <?php echo e(number_format($pt['total_paid'], 0, ',', '.')); ?>">
                            <div class="w-full flex items-end justify-center gap-0.5 h-44">
                                <div class="w-2.5 sm:w-3 rounded-t bg-[#142B4A] <?php echo e($pt['is_selected_month'] ? 'opacity-100' : 'opacity-35'); ?> transition-all" style="height: <?php echo e(max($pt['total_cost'] > 0 ? 4 : 0, $hCost)); ?>%"></div>
                                <div class="w-2.5 sm:w-3 rounded-t bg-emerald-500 <?php echo e($pt['is_selected_month'] ? 'opacity-100' : 'opacity-35'); ?> transition-all" style="height: <?php echo e(max($pt['total_paid'] > 0 ? 4 : 0, $hPaid)); ?>%"></div>
                            </div>
                            <span class="text-[10px] font-mono <?php echo e(($selectedMonth === $pt['month']) ? 'font-black text-emerald-700' : 'text-slate-500'); ?>">
                                <?php echo e(substr($pt['name'], 0, 3)); ?>

                            </span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">2. Distribusi Komponen Biaya Payroll</h3>
                    <p class="text-xs text-slate-500">Proporsi gaji pokok, tunjangan, bonus, borongan, THR &amp; potongan (<?php echo e($scopeLabel); ?>)</p>
                </div>
                <div class="space-y-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $dist; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700"><?php echo e($d['label']); ?></span>
                                <span class="font-mono tabular-nums text-slate-800 font-bold">
                                    Rp <?php echo e(number_format($d['amount'], 0, ',', '.')); ?>

                                    <span class="text-slate-400 font-normal">(<?php echo e($d['pct']); ?>%)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all" style="width: <?php echo e(min(100, $d['pct'])); ?>%; background-color: <?php echo e($d['color']); ?>"></div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">3. Komposisi Kompensasi (Staf vs Operasional)</h3>
                    <p class="text-xs text-slate-500">Sebaran gaji bersih reguler berdasarkan kelompok jabatan</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $comp['by_group'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $grp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $grpPct = $groupTotal > 0 ? round(($grp['amount'] / $groupTotal) * 100, 1) : 0;
                        ?>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase text-slate-600"><?php echo e($grp['label']); ?></span>
                                <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-mono tabular-nums font-bold text-slate-700">
                                    <?php echo e($grpPct); ?>%
                                </span>
                            </div>
                            <div class="text-lg font-black text-slate-900 font-mono tabular-nums">
                                Rp <?php echo e(number_format($grp['amount'], 0, ',', '.')); ?>

                            </div>
                            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-full rounded-full <?php echo e($grp['label'] === 'Staf' ? 'bg-[#142B4A]' : 'bg-emerald-600'); ?>" style="width: <?php echo e($grpPct); ?>%"></div>
                            </div>
                            <div class="text-[11px] text-slate-500"><?php echo e($grp['records']); ?> record periode karyawan</div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">4. Tren Jumlah Karyawan (<?php echo e($payrollData['year']); ?>)</h3>
                        <p class="text-xs text-slate-500">Jumlah karyawan reguler &amp; pekerja borongan per bulan</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-teal-600 inline-block"></span> Reguler</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-400 inline-block"></span> Borongan</span>
                    </div>
                </div>
                <div class="h-44 flex items-end gap-1.5 pt-4 border-b border-slate-200 px-1">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $empTrends; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $et): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $hTot = $maxEmpTrend > 0 ? round(($et['total_employees'] / $maxEmpTrend) * 100, 1) : 0;
                        ?>
                        <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end" title="<?php echo e($et['name']); ?>: <?php echo e($et['regular_employees']); ?> Reguler, <?php echo e($et['borongan_workers']); ?> Borongan">
                            <span class="text-[9px] font-mono tabular-nums text-slate-500"><?php echo e($et['total_employees'] > 0 ? $et['total_employees'] : ''); ?></span>
                            <div class="w-4 sm:w-5 rounded-t bg-teal-600 <?php echo e($et['is_selected_month'] ? 'opacity-100' : 'opacity-35'); ?>" style="height: <?php echo e(max($et['total_employees'] > 0 ? 6 : 0, $hTot)); ?>%"></div>
                            <span class="text-[10px] font-mono <?php echo e(($selectedMonth === $et['month']) ? 'font-black text-teal-700' : 'text-slate-500'); ?>">
                                <?php echo e(substr($et['name'], 0, 3)); ?>

                            </span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Payment Status Breakdown -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Status Pembayaran Payroll (<?php echo e($scopeLabel); ?>)</h3>
                    <p class="text-xs text-slate-500">Pemisahan status Lunas (Paid), Tertunda (Pending), dan Belum Dibayar (Unpaid)</p>
                </div>
                <span class="text-xs font-mono tabular-nums font-bold text-emerald-700">
                    Total Terbayar: Rp <?php echo e(number_format($payStatus['totals']['total_paid'] ?? 0, 0, ',', '.')); ?>

                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[11px]">
                        <tr>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3 text-center text-emerald-700">Paid (Qty / Rp)</th>
                            <th class="px-5 py-3 text-center text-amber-700">Pending (Qty / Rp)</th>
                            <th class="px-5 py-3 text-center text-slate-600">Unpaid (Qty / Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono tabular-nums">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['regular' => 'Payroll Reguler', 'borongan' => 'Borongan Trimming', 'thr' => 'THR Karyawan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $catKey => $catLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $st = $payStatus[$catKey] ?? []; ?>
                            <tr>
                                <td class="px-5 py-3 font-sans font-bold text-slate-800"><?php echo e($catLabel); ?></td>
                                <td class="px-5 py-3 text-center text-emerald-700">
                                    <?php echo e($st['paid_count'] ?? 0); ?> / Rp <?php echo e(number_format($st['paid_amount'] ?? 0, 0, ',', '.')); ?>

                                </td>
                                <td class="px-5 py-3 text-center text-amber-700">
                                    <?php echo e($st['pending_count'] ?? 0); ?> / Rp <?php echo e(number_format($st['pending_amount'] ?? 0, 0, ',', '.')); ?>

                                </td>
                                <td class="px-5 py-3 text-center text-slate-600">
                                    <?php echo e($st['unpaid_count'] ?? 0); ?> / Rp <?php echo e(number_format($st['unpaid_amount'] ?? 0, 0, ',', '.')); ?>

                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Employee Payroll Summary -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ringkasan Payroll per Karyawan (<?php echo e($scopeLabel); ?>)</h3>
                    <p class="text-xs text-slate-500">Agregasi langsung catatan gaji, tunjangan, potongan, dan THR karyawan</p>
                </div>
                <span class="text-xs font-mono tabular-nums text-slate-500"><?php echo e(count($empSummary)); ?> Karyawan Tercatat</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono tabular-nums">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Karyawan</th>
                            <th class="px-4 py-3">Grup</th>
                            <th class="px-4 py-3 text-center">Periode</th>
                            <th class="px-4 py-3 text-right">Gaji Pokok</th>
                            <th class="px-4 py-3 text-right">Bonus</th>
                            <th class="px-4 py-3 text-right">Tugas</th>
                            <th class="px-4 py-3 text-right">Pot. Absen</th>
                            <th class="px-4 py-3 text-right">Total Net</th>
                            <th class="px-4 py-3 text-right">THR</th>
                            <th class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $empSummary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $emp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-sans">
                                    <div class="font-bold text-slate-800"><?php echo e($emp['name']); ?></div>
                                    <div class="text-[10px] text-slate-400"><?php echo e($emp['employee_code'] ?? '-'); ?> • <?php echo e($emp['department'] ?? 'Produksi'); ?></div>
                                </td>
                                <td class="px-4 py-3 font-sans uppercase text-[10px] font-bold text-slate-600"><?php echo e($emp['employee_group']); ?></td>
                                <td class="px-4 py-3 text-center text-slate-700"><?php echo e($emp['periods_count']); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e(number_format($emp['total_base_salary'], 0, ',', '.')); ?></td>
                                <td class="px-4 py-3 text-right text-teal-700"><?php echo e(number_format($emp['total_bonus'], 0, ',', '.')); ?></td>
                                <td class="px-4 py-3 text-right text-slate-600"><?php echo e(number_format($emp['total_duties'], 0, ',', '.')); ?></td>
                                <td class="px-4 py-3 text-right text-slate-600"><?php echo e($emp['total_deductions'] > 0 ? '-' . number_format($emp['total_deductions'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700"><?php echo e(number_format($emp['total_net_salary'], 0, ',', '.')); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($emp['total_thr'] > 0 ? number_format($emp['total_thr'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-center font-sans">
                                    <?php
                                        $badgeClass = match($emp['payment_status']) {
                                            'paid' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                            'pending' => 'bg-amber-50 text-amber-700 border border-amber-200',
                                            default => 'bg-slate-100 text-slate-700 border border-slate-200',
                                        };
                                    ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?php echo e($badgeClass); ?>">
                                        <?php echo e($emp['payment_status']); ?>

                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="10" class="px-5 py-8 text-center text-slate-400 font-sans">
                                    Belum ada catatan gaji karyawan pada periode yang dipilih.
                                </td>
                            </tr>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Monthly Payroll Recap -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-900">Rekapitulasi Payroll Bulanan (<?php echo e($scopeLabel); ?>)</h3>
                <p class="text-xs text-slate-500">Ringkasan biaya reguler, borongan, THR, dan saldo yang belum dibayarkan per bulan</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono tabular-nums">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Bulan</th>
                            <th class="px-4 py-3 text-center">Karyawan</th>
                            <th class="px-4 py-3 text-right">Reguler Tercatat</th>
                            <th class="px-4 py-3 text-right">Borongan</th>
                            <th class="px-4 py-3 text-right">THR</th>
                            <th class="px-4 py-3 text-right">Total Biaya</th>
                            <th class="px-4 py-3 text-right text-emerald-700">Terbayar</th>
                            <th class="px-4 py-3 text-right text-amber-700">Belum Dibayar</th>
                            <th class="px-4 py-3 text-center font-sans">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $monthlyRecap; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-sans font-bold text-slate-800"><?php echo e($mr['name']); ?></td>
                                <td class="px-4 py-3 text-center text-slate-700"><?php echo e($mr['employee_count'] + $mr['borongan_worker_count']); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($mr['regular_recorded'] > 0 ? number_format($mr['regular_recorded'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($mr['borongan_payable'] > 0 ? number_format($mr['borongan_payable'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($mr['thr_recorded'] > 0 ? number_format($mr['thr_recorded'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900"><?php echo e($mr['total_cost'] > 0 ? number_format($mr['total_cost'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-700"><?php echo e($mr['total_paid'] > 0 ? number_format($mr['total_paid'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-right font-semibold text-amber-700"><?php echo e($mr['unpaid_balance'] > 0 ? number_format($mr['unpaid_balance'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-3 text-center font-sans text-[11px] uppercase font-bold text-slate-600">
                                    <?php echo e($mr['status']); ?>

                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="9" class="px-5 py-8 text-center text-slate-400 font-sans">
                                    Belum ada periode payroll yang diinisialisasi.
                                </td>
                            </tr>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 5: ANALITIK UANG MAKAN (INTEGRATED WITH DRAWER & CHART) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'meal_allowance'): ?>
        <?php
            $mSum = $mealAllowanceData['summary'] ?? [];
            $mChart = $mealAllowanceData['chart'] ?? ['monthly_bars' => [], 'average_line' => 0, 'max_amount' => 1];
            $mBars = $mChart['monthly_bars'] ?? [];
            $mAvgLine = (float) ($mChart['average_line'] ?? 0);
            $mMaxAmount = max(1.0, (float) ($mChart['max_amount'] ?? 1));
            $avgLinePct = min(100, round(($mAvgLine / $mMaxAmount) * 100, 1));
            $mRecap = $mealAllowanceData['monthly_recap'] ?? [];
            $inputTargetUrl = $selectedYear
                ? route('meal-allowance.workspace', ['year' => $selectedYear->year, 'month' => $selectedMonth ?? 1])
                : '#';
        ?>

        <div class="space-y-6"
             x-data="{
                recapMonths: <?php echo \Illuminate\Support\Js::from($mRecap)->toHtml() ?>,
                drawerOpen: false,
                activeMonthDrawer: null,
                inputMonthPickerOpen: false,
                openMonthDrawer(monthNum) {
                    const found = this.recapMonths.find(item => Number(item.month) === Number(monthNum));
                    if (found) {
                        this.activeMonthDrawer = found;
                        this.drawerOpen = true;
                    }
                },
                closeDrawer() {
                    this.drawerOpen = false;
                },
                formatRp(val) {
                    const num = Number(val || 0);
                    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
                }
             }"
             @keydown.escape.window="drawerOpen = false; inputMonthPickerOpen = false">

            <!-- Header Ringkas Tab 5 + Action Buttons -->
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Analitik &amp; Rekap Uang Makan (<?php echo e($scopeLabel); ?>)</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold uppercase">
                            Terpisah dari Biaya Ops &amp; Payroll
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        Rekap pembelian kebutuhan makan bulanan beserta tren MoM % dan rincian transaksi per bulan. Klik baris bulan di tabel untuk membuka detail transaksi.
                    </p>
                </div>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear): ?>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedMonth !== null): ?>
                            <a href="<?php echo e($inputTargetUrl); ?>"
                               class="px-3.5 py-2 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold transition-all shadow-2xs inline-flex items-center gap-1.5">
                                <span>+ Input Uang Makan</span>
                            </a>
                        <?php else: ?>
                            <button type="button"
                                    @click="inputMonthPickerOpen = true"
                                    class="px-3.5 py-2 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold transition-all shadow-2xs inline-flex items-center gap-1.5 cursor-pointer">
                                <span>+ Input Uang Makan</span>
                            </button>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <a href="<?php echo e(route('company.analytics.meal-allowance.export', array_filter(['year' => $selectedYear->year, 'month' => $selectedMonth]))); ?>"
                           class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all shadow-2xs inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Export Rekap</span>
                        </a>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>

            <!-- 4 KPI Cards Uang Makan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
                <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Periode Ini</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/80 text-[10px] font-bold font-mono">IDR</span>
                    </div>
                    <div class="text-2xl font-black text-amber-800 font-mono tabular-nums">
                        Rp <?php echo e(number_format($mSum['total_amount'] ?? 0, 0, ',', '.')); ?>

                    </div>
                    <p class="text-[11px] text-slate-500 tabular-nums">
                        <?php echo e($mSum['active_months_count'] ?? 0); ?> bulan tercatat • <?php echo e($mSum['total_entries_count'] ?? 0); ?> transaksi item
                    </p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rata-rata per Bulan</span>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold font-mono">AVG/BLN</span>
                    </div>
                    <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                        Rp <?php echo e(number_format($mSum['average_per_month'] ?? 0, 0, ',', '.')); ?>

                    </div>
                    <p class="text-[11px] text-slate-500 tabular-nums">
                        <?php echo e($selectedMonth ? 'Nominal pada bulan terpilih' : 'Rata-rata per bulan yang memiliki catatan'); ?>

                    </p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Puncak Pengeluaran (Bulan)</span>
                        <span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200/80 text-[10px] font-bold font-mono">PEAK</span>
                    </div>
                    <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                        Rp <?php echo e(number_format($mSum['peak_month_amount'] ?? 0, 0, ',', '.')); ?>

                    </div>
                    <p class="text-[11px] text-slate-500">
                        <?php echo e(!empty($mSum['peak_month_name']) ? 'Tertinggi pada bulan ' . $mSum['peak_month_name'] : 'Rp 0 — Belum ada catatan'); ?>

                    </p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rata-rata Biaya per Transaksi</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-bold font-mono">UNIT</span>
                    </div>
                    <div class="text-2xl font-black text-emerald-700 font-mono tabular-nums">
                        Rp <?php echo e(number_format($mSum['average_per_entry'] ?? 0, 0, ',', '.')); ?>

                    </div>
                    <p class="text-[11px] text-slate-500 tabular-nums">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($mSum['total_active_days'] ?? 0) > 0): ?>
                            Rata-rata/hari: Rp <?php echo e(number_format($mSum['average_per_day'] ?? 0, 0, ',', '.')); ?> (<?php echo e($mSum['total_active_days']); ?> hari)
                        <?php else: ?>
                            Dari <?php echo e($mSum['total_entries_count'] ?? 0); ?> baris item tercatat
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </p>
                </div>
            </div>

            <!-- Bar Chart + Average Dashed Reference Line with Hover Tooltips -->
            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Tren Pengeluaran Uang Makan Bulanan (<?php echo e($mealAllowanceData['year'] ?? ''); ?>)</h3>
                        <p class="text-xs text-slate-500">Arahkan kursor pada batang grafik untuk melihat nominal dan perbandingan MoM %</p>
                    </div>
                    <div class="flex items-center gap-4 text-[11px] text-slate-600 tabular-nums">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-xs bg-amber-600 inline-block"></span> Pengeluaran Bulanan
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-5 border-t-2 border-dashed border-slate-500 inline-block"></span>
                            Rata-rata: <strong class="font-mono text-slate-800">Rp <?php echo e(number_format($mAvgLine, 0, ',', '.')); ?></strong>
                        </span>
                    </div>
                </div>

                <div class="relative pt-8 pb-2">
                    <div class="relative h-56 border-b border-slate-200 flex items-end gap-1.5 sm:gap-2 px-1">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mAvgLine > 0): ?>
                            <div class="absolute inset-x-0 border-t-2 border-dashed border-slate-400/80 pointer-events-none z-10"
                                 style="bottom: <?php echo e($avgLinePct); ?>%;">
                                <span class="absolute right-1 -top-5 px-1.5 py-0.5 rounded bg-slate-800 text-white text-[9px] font-mono tabular-nums">
                                    Avg Rp <?php echo e(number_format($mAvgLine, 0, ',', '.')); ?>

                                </span>
                            </div>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $mBars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $barPct = $mMaxAmount > 0 ? round(($bar['amount'] / $mMaxAmount) * 100, 1) : 0;
                                $barHeight = $bar['amount'] > 0 ? max(4, $barPct) : 0;
                            ?>
                            <div class="relative flex-1 h-full flex flex-col items-center justify-end group cursor-pointer"
                                 @click="openMonthDrawer(<?php echo e($bar['month']); ?>)">
                                <!-- Hover Tooltip -->
                                <div class="hidden group-hover:flex flex-col items-center absolute -top-2 -translate-y-full left-1/2 -translate-x-1/2 z-20 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[10px] whitespace-nowrap shadow-lg pointer-events-none">
                                    <span class="font-bold"><?php echo e($bar['name']); ?></span>
                                    <span class="font-mono tabular-nums">Rp <?php echo e(number_format($bar['amount'], 0, ',', '.')); ?></span>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($bar['mom_pct'] !== null): ?>
                                        <span class="font-mono tabular-nums text-amber-200">
                                            MoM: <?php echo e($bar['mom_pct'] >= 0 ? '+' : ''); ?><?php echo e(number_format($bar['mom_pct'], 1, ',', '.')); ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-300">MoM: -</span>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>

                                <div class="w-full max-w-[34px] rounded-t-md bg-amber-600 group-hover:bg-amber-700 <?php echo e($bar['is_selected'] ? 'opacity-100' : 'opacity-35'); ?> transition-all"
                                     style="height: <?php echo e($barHeight); ?>%;"></div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>

                    <div class="flex items-center gap-1.5 sm:gap-2 px-1 pt-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $mBars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex-1 text-center text-[10px] font-mono <?php echo e(($selectedMonth === $bar['month']) ? 'font-black text-amber-800' : 'text-slate-500'); ?>">
                                <?php echo e($bar['short_name']); ?>

                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tabel Rekap Pengeluaran Uang Makan per Bulan (Jan-Des) -->
            <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Rekap Pengeluaran Uang Makan per Bulan (<?php echo e($scopeLabel); ?>)</h3>
                        <p class="text-xs text-slate-500">Klik baris bulan mana saja untuk melihat daftar rincian pembelian pada bulan tersebut</p>
                    </div>
                    <span class="text-xs font-mono tabular-nums text-slate-500">
                        <?php echo e(count($mRecap)); ?> Bulan Ditampilkan
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[11px]">
                            <tr>
                                <th class="px-5 py-3.5">Bulan</th>
                                <th class="px-5 py-3.5 text-right">Total Nominal (Rp)</th>
                                <th class="px-5 py-3.5 text-right">Jumlah Hari / Transaksi</th>
                                <th class="px-5 py-3.5 text-right">Total Kuantitas / Tabel</th>
                                <th class="px-5 py-3.5 text-right">Selisih MoM (%)</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 tabular-nums">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $mRecap; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php
                                    $statusPill = match($mr['status']) {
                                        'Selesai' => 'bg-teal-50 text-teal-700 border border-teal-200',
                                        'Tercatat' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                        default => 'bg-slate-100 text-slate-600 border border-slate-200',
                                    };
                                    $mom = $mr['mom_pct'];
                                ?>
                                <tr @click="openMonthDrawer(<?php echo e($mr['month']); ?>)"
                                    class="hover:bg-amber-50/40 transition-colors cursor-pointer">
                                    <td class="px-5 py-3.5 font-bold text-slate-800 flex items-center gap-2">
                                        <span><?php echo e($mr['name']); ?></span>
                                        <span class="text-[10px] font-medium text-amber-700">Lihat Detail →</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mr['has_data']): ?>
                                            <span class="font-bold text-slate-900">Rp <?php echo e(number_format($mr['total_amount'], 0, ',', '.')); ?></span>
                                        <?php else: ?>
                                            <span class="text-slate-400">Rp 0 — Belum ada catatan</span>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-slate-700">
                                        <?php echo e($mr['active_days']); ?> hari / <?php echo e($mr['entries_count']); ?> item
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-slate-700">
                                        <?php echo e($mr['total_quantity_kg'] > 0 ? number_format($mr['total_quantity_kg'], 1, ',', '.') . ' Kg/Unit' : ($mr['tables_count'] > 0 ? $mr['tables_count'] . ' tabel' : '-')); ?>

                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mom === null): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-semibold">-</span>
                                        <?php elseif($mom > 0): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                                +<?php echo e(number_format($mom, 1, ',', '.')); ?>%
                                            </span>
                                        <?php elseif($mom < 0): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                <?php echo e(number_format($mom, 1, ',', '.')); ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">0,0%</span>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase <?php echo e($statusPill); ?>">
                                            <?php echo e($mr['status']); ?>

                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                        Rp 0 — Belum ada catatan Uang Makan untuk periode ini.
                                    </td>
                                </tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                        <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-bold text-slate-900 tabular-nums">
                            <tr>
                                <td class="px-5 py-3.5">Total Tahunan</td>
                                <td class="px-5 py-3.5 text-right font-mono text-amber-800">
                                    Rp <?php echo e(number_format($mSum['total_amount'] ?? 0, 0, ',', '.')); ?>

                                </td>
                                <td class="px-5 py-3.5 text-right font-mono">
                                    <?php echo e($mSum['total_active_days'] ?? 0); ?> hari / <?php echo e($mSum['total_entries_count'] ?? 0); ?> item
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono">
                                    <?php echo e(($mSum['total_quantity_kg'] ?? 0) > 0 ? number_format($mSum['total_quantity_kg'], 1, ',', '.') . ' Kg/Unit' : '-'); ?>

                                </td>
                                <td class="px-5 py-3.5 text-right font-mono">-</td>
                                <td class="px-5 py-3.5 text-center">-</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Quick Month Picker Modal for "+ Input Uang Makan" when "Semua Bulan" is active -->
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear && $selectedMonth === null): ?>
                <div x-show="inputMonthPickerOpen" x-cloak class="fixed inset-0 z-[120] overflow-y-auto" role="dialog" aria-modal="true">
                    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]" @click="inputMonthPickerOpen = false"></div>
                    <div class="min-h-full flex items-center justify-center p-4">
                        <div class="relative z-10 w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl p-6 space-y-4" @click.stop>
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Pilih Bulan Input Uang Makan</h3>
                                    <p class="text-xs text-slate-500">Tahun Operasional <?php echo e($selectedYear->year); ?></p>
                                </div>
                                <button type="button" @click="inputMonthPickerOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">✕</button>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mNum => $mLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <a href="<?php echo e(route('meal-allowance.workspace', ['year' => $selectedYear->year, 'month' => $mNum])); ?>"
                                       class="px-3 py-2.5 rounded-xl bg-amber-50/60 hover:bg-amber-700 text-amber-900 hover:text-white border border-amber-200/80 text-xs font-bold text-center transition-colors">
                                        <?php echo e($mLabel); ?>

                                    </a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <!-- Slide-Over Detail Drawer (Transaksi Uang Makan Bulan Terpilih) -->
            <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-[130] overflow-hidden" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]" @click="closeDrawer()"></div>
                <div class="fixed inset-y-0 right-0 max-w-xl w-full bg-white shadow-2xl border-l border-slate-200 flex flex-col z-10" @click.stop>
                    <div class="p-5 border-b border-slate-200 flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-extrabold text-slate-900"
                                    x-text="activeMonthDrawer ? ('Detail Uang Makan — ' + activeMonthDrawer.name + ' <?php echo e($mealAllowanceData['year'] ?? ''); ?>') : ''"></h3>
                                <span x-show="activeMonthDrawer"
                                      class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                      :class="activeMonthDrawer && activeMonthDrawer.status === 'Tercatat' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (activeMonthDrawer && activeMonthDrawer.status === 'Selesai' ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'bg-slate-100 text-slate-600 border border-slate-200')"
                                      x-text="activeMonthDrawer ? activeMonthDrawer.status : ''"></span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1 tabular-nums"
                               x-text="activeMonthDrawer ? ('Total: ' + formatRp(activeMonthDrawer.total_amount) + ' • ' + activeMonthDrawer.entries_count + ' item tercatat') : ''"></p>
                        </div>
                        <button type="button" @click="closeDrawer()" class="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">✕</button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-5 space-y-4">
                        <template x-if="activeMonthDrawer && activeMonthDrawer.entries && activeMonthDrawer.entries.length > 0">
                            <div class="rounded-xl border border-slate-200 overflow-hidden">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[10px]">
                                        <tr>
                                            <th class="px-3 py-2.5">Tanggal</th>
                                            <th class="px-3 py-2.5">Nama Barang</th>
                                            <th class="px-3 py-2.5 text-right">Jumlah/Kg</th>
                                            <th class="px-3 py-2.5 text-right">Harga (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 tabular-nums">
                                        <template x-for="item in activeMonthDrawer.entries" :key="item.id">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="px-3 py-2.5 font-mono text-slate-600 whitespace-nowrap" x-text="item.purchase_date"></td>
                                                <td class="px-3 py-2.5 font-semibold text-slate-800" x-text="item.item_name"></td>
                                                <td class="px-3 py-2.5 text-right font-mono text-slate-600" x-text="item.quantity_kg"></td>
                                                <td class="px-3 py-2.5 text-right font-mono font-bold text-slate-900" x-text="formatRp(item.price)"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>

                        <template x-if="!activeMonthDrawer || !activeMonthDrawer.entries || activeMonthDrawer.entries.length === 0">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-8 text-center space-y-2">
                                <p class="text-sm font-bold text-slate-700 font-mono">Rp 0 — Belum ada catatan</p>
                                <p class="text-xs text-slate-500">Belum ada transaksi Uang Makan yang diisi pada bulan ini.</p>
                            </div>
                        </template>
                    </div>

                    <div class="p-4 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                        <a :href="activeMonthDrawer ? activeMonthDrawer.export_url : '#'"
                           class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold">
                            Export Excel Bulan Ini
                        </a>
                        <a :href="activeMonthDrawer ? activeMonthDrawer.workspace_url : '#'"
                           class="px-4 py-2 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold">
                            Buka Lembar Kerja Uang Makan →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 6: KOMPARASI TAHUNAN -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'comparison'): ?>
        <?php
            $comparisonList = $comparisonData['comparison'] ?? [];
        ?>

        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Perbandingan Kinerja Konsolidasi Lintas Tahun Operasional</h3>
                    <p class="text-xs text-slate-500">Mencakup performa keuangan konsolidasi, biaya operasional Analisa, beban Payroll, Uang Makan, dan jumlah karyawan (aktif maupun diarsipkan)</p>
                </div>
                <span class="text-xs font-mono tabular-nums text-slate-500">Total: <?php echo e(count($comparisonList)); ?> Tahun Terdaftar</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono tabular-nums">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3.5">Tahun</th>
                            <th class="px-4 py-3.5 font-sans">Status</th>
                            <th class="px-4 py-3.5 text-right">Omzet (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Gross Margin (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Biaya Ops (Rp)</th>
                            <th class="px-4 py-3.5 text-right text-emerald-700">Beban Payroll (Rp)</th>
                            <th class="px-4 py-3.5 text-right text-amber-700">Uang Makan (Rp)</th>
                            <th class="px-4 py-3.5 text-center">Karyawan</th>
                            <th class="px-4 py-3.5 text-right">Rata-rata Kompensasi</th>
                            <th class="px-4 py-3.5 text-right text-teal-700">THR (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Input RM (Kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $comparisonList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php $cp = $c['payroll'] ?? []; ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-4 font-sans font-black text-slate-900 text-sm"><?php echo e($c['year']); ?></td>
                                <td class="px-4 py-4 font-sans">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase <?php echo e($c['is_archived'] ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'); ?>">
                                        <?php echo e($c['is_archived'] ? 'Diarsipkan' : 'Aktif'); ?>

                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right text-slate-800"><?php echo e($c['financial']['total_omset'] > 0 ? number_format($c['financial']['total_omset'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-right font-bold text-emerald-700"><?php echo e($c['financial']['total_margin'] > 0 ? number_format($c['financial']['total_margin'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-right text-amber-700"><?php echo e($c['financial']['total_cost'] > 0 ? number_format($c['financial']['total_cost'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-right font-semibold text-emerald-700"><?php echo e(($cp['total_payroll_expense'] ?? 0) > 0 ? number_format($cp['total_payroll_expense'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-right font-semibold text-amber-700"><?php echo e(($c['financial']['total_meal_allowance'] ?? 0) > 0 ? number_format($c['financial']['total_meal_allowance'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-center text-slate-700"><?php echo e(($cp['employee_count'] ?? 0) > 0 ? $cp['employee_count'] : '-'); ?></td>
                                <td class="px-4 py-4 text-right text-slate-700"><?php echo e(($cp['average_compensation'] ?? 0) > 0 ? number_format($cp['average_compensation'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-right text-teal-700"><?php echo e(($cp['thr_total'] ?? 0) > 0 ? number_format($cp['thr_total'], 0, ',', '.') : '-'); ?></td>
                                <td class="px-4 py-4 text-right font-black <?php echo e($c['financial']['total_nett'] < 0 ? 'text-slate-700' : 'text-[#142B4A]'); ?>">
                                    <?php echo e($c['financial']['total_nett'] != 0 ? number_format($c['financial']['total_nett'], 0, ',', '.') : '-'); ?>

                                </td>
                                <td class="px-4 py-4 text-right text-slate-700"><?php echo e($c['operational']['total_rm_kg'] > 0 ? number_format($c['operational']['total_rm_kg'], 1, ',', '.') : '-'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="12" class="px-5 py-8 text-center text-slate-400 font-sans">
                                    Belum ada tahun operasional yang terdaftar.
                                </td>
                            </tr>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['title' => 'Analitik Perusahaan — PT Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/company/analytics.blade.php ENDPATH**/ ?>