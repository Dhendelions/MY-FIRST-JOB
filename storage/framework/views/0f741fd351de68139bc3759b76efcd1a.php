<?php $__env->startSection('content'); ?>
<?php
    $monthOptions = $monthOptions ?? [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $appliedFilters = $appliedFilters ?? [
        'month' => $selectedMonth ?? null,
        'month_from' => null,
        'month_to' => null,
        'date_from' => null,
        'date_to' => null,
        'commodity' => null,
        'product' => null,
        'period_mode' => ($selectedMonth ?? null) ? 'single_month' : 'all',
    ];
    $filterOptions = $filterOptions ?? ['commodities' => [], 'products' => []];
    $selectedMonth = $appliedFilters['month'] ?? null;
    $monthFrom = $appliedFilters['month_from'] ?? null;
    $monthTo = $appliedFilters['month_to'] ?? null;
    $dateFrom = $appliedFilters['date_from'] ?? null;
    $dateTo = $appliedFilters['date_to'] ?? null;
    $selectedCommodity = $appliedFilters['commodity'] ?? null;
    $selectedProduct = $appliedFilters['product'] ?? null;
    $periodMode = $appliedFilters['period_mode'] ?? 'all';

    $activeMonthText = match ($periodMode) {
        'single_month' => $monthOptions[$selectedMonth] ?? ('Bulan ' . $selectedMonth),
        'month_range' => ($monthOptions[$monthFrom] ?? $monthFrom) . ' – ' . ($monthOptions[$monthTo] ?? $monthTo),
        'date_range' => ($dateFrom ?: 'Awal') . ' s/d ' . ($dateTo ?: 'Akhir'),
        default => 'Semua Bulan',
    };

    $scopeLabel = match ($periodMode) {
        'single_month' => ($monthOptions[$selectedMonth] ?? ('Bulan ' . $selectedMonth)) . ' ' . ($selectedYear?->year ?? ''),
        'month_range' => $activeMonthText . ' ' . ($selectedYear?->year ?? ''),
        'date_range' => 'Rentang ' . $activeMonthText,
        default => 'Setahun Penuh ' . ($selectedYear?->year ?? ''),
    };

    $hasExtraFilters = ($selectedMonth !== null || $monthFrom !== null || $monthTo !== null || $dateFrom !== null || $dateTo !== null || $selectedCommodity !== null || $selectedProduct !== null);
    $commodityLabelMap = collect($filterOptions['commodities'] ?? [])->pluck('label', 'key')->all();
    $productLabelMap = collect($filterOptions['products'] ?? [])->pluck('label', 'key')->all();

    $activeCommodityText = $selectedCommodity ? ($commodityLabelMap[$selectedCommodity] ?? $selectedCommodity) : null;
    $activeProductText = $selectedProduct ? ($productLabelMap[$selectedProduct] ?? $selectedProduct) : null;

    // Formatting helpers strictly distinguishing Unavailable (Belum tersedia / —) vs recorded 0
    $fmtRp = function (mixed $val, bool $available = true): string {
        if (!$available || $val === null) {
            return 'Belum tersedia';
        }
        $n = (float) $val;
        $abs = 'Rp ' . number_format(abs($n), 0, ',', '.');
        return $n < -0.004 ? '-' . $abs : $abs;
    };
    $fmtRpCell = function (mixed $val, bool $available = true): string {
        if (!$available || $val === null) {
            return '—';
        }
        $n = (float) $val;
        return ($n < -0.004 ? '-' : '') . number_format(abs($n), 0, ',', '.');
    };
    $fmtKg = function (mixed $val, bool $available = true, int $dec = 1): string {
        if (!$available || $val === null) {
            return 'Belum tersedia';
        }
        return number_format((float) $val, $dec, ',', '.') . ' Kg';
    };
    $fmtPct = function (mixed $val, bool $available = true, int $dec = 1): string {
        if (!$available || $val === null) {
            return '—';
        }
        return number_format((float) $val, $dec, ',', '.') . '%';
    };
    $fmtNum = function (mixed $val, bool $available = true): string {
        if (!$available || $val === null) {
            return 'Belum tersedia';
        }
        return number_format((float) $val, 0, ',', '.');
    };

    $persistedQuery = array_filter([
        'year' => $selectedYear?->year,
        'month' => $selectedMonth,
        'month_from' => $monthFrom,
        'month_to' => $monthTo,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'commodity' => $selectedCommodity,
        'product' => $selectedProduct,
    ], fn ($v) => $v !== null && $v !== '');
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6"
     x-data="{
        filterLoading: false,
        periodPickerMode: '<?php echo e(in_array($periodMode, ['month_range', 'date_range'], true) ? $periodMode : 'month'); ?>',
        filterError: '',
        submitFilters(formEl) {
            this.filterError = '';
            const dFrom = formEl.querySelector('[name=date_from]')?.value;
            const dTo = formEl.querySelector('[name=date_to]')?.value;
            if (dFrom && dTo && dFrom > dTo) {
                this.filterError = 'Tanggal mulai tidak boleh melebihi tanggal selesai.';
                return false;
            }
            this.filterLoading = true;
            formEl.submit();
            return true;
        }
     }">

    <!-- 1. Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Analitik Perusahaan</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Pusat laporan terpadu hasil akhir Analisa (Produksi, Biaya, Margin, Rank/Keuangan) dan Payroll (Absensi, Borongan, Gaji, THR) — baca-saja tanpa menimpa data historis.
            </p>
        </div>

        <div x-show="filterLoading" x-cloak class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#142B4A] text-white text-xs font-bold shadow-xs">
            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span>Memuat laporan...</span>
        </div>
    </div>

    <!-- 2. Pill / Segmented Tab Navigation (Preserved 6 Tabs) -->
    <div class="bg-white p-1.5 rounded-xl border border-slate-200/60 shadow-2xs overflow-x-auto">
        <nav class="flex items-center gap-1 min-w-max" aria-label="Navigasi Tab Analitik">
            <?php
                $tabDefs = [
                    'overview' => [
                        'label' => '1. Ringkasan',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_merge(['tab' => 'overview'], $persistedQuery)),
                    ],
                    'financial' => [
                        'label' => '2. Analitik Keuangan',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_merge(['tab' => 'financial'], $persistedQuery)),
                    ],
                    'operational' => [
                        'label' => '3. Analitik Operasional',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_merge(['tab' => 'operational'], $persistedQuery)),
                    ],
                    'payroll' => [
                        'label' => '4. Analitik Payroll',
                        'activeClass' => 'bg-emerald-700 text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-emerald-800 hover:bg-emerald-50/70',
                        'url' => route('company.analytics', array_merge(['tab' => 'payroll'], $persistedQuery)),
                    ],
                    'meal_allowance' => [
                        'label' => '5. Uang Makan',
                        'activeClass' => 'bg-amber-700 text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-amber-800 hover:bg-amber-50/70',
                        'url' => route('company.analytics', array_merge(['tab' => 'meal_allowance'], $persistedQuery)),
                    ],
                    'comparison' => [
                        'label' => '6. Komparasi Tahunan',
                        'activeClass' => 'bg-[#142B4A] text-white shadow-xs',
                        'idleClass' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80',
                        'url' => route('company.analytics', array_filter(['tab' => 'comparison', 'commodity' => $selectedCommodity, 'product' => $selectedProduct])),
                    ],
                ];
            ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tabDefs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tabKey => $tabMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($tabKey === 'payroll' && !$user->isOwner()): ?>
                    <?php continue; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <a href="<?php echo e($tabMeta['url']); ?>"
                   @click="filterLoading = true"
                   class="px-3.5 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition-all <?php echo e($activeTab === $tabKey ? $tabMeta['activeClass'] : $tabMeta['idleClass']); ?>">
                    <?php echo e($tabMeta['label']); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </nav>
    </div>

    <!-- 3. Global Reactive Filters (Tahun, Bulan / Rentang Tanggal, Komoditas, Produk) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab !== 'comparison'): ?>
        <form method="GET"
              action="<?php echo e(route('company.analytics')); ?>"
              @submit.prevent="submitFilters($el)"
              class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs space-y-3">
            <input type="hidden" name="tab" value="<?php echo e($activeTab); ?>">

            <!-- Top Row: Years + Status & Quick Active Badges -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Tahun Operasional</span>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $allYears; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('company.analytics', array_filter(array_merge($persistedQuery, ['tab' => $activeTab, 'year' => $y->year])))); ?>"
                               @click="filterLoading = true"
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

                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeCommodityText): ?> • <?php echo e($activeCommodityText); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeProductText): ?> • <?php echo e($activeProductText); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedMonth !== null): ?>
                            <a href="<?php echo e(route('company.analytics', array_filter(['tab' => $activeTab, 'year' => $selectedYear->year, 'commodity' => $selectedCommodity, 'product' => $selectedProduct]))); ?>"
                               @click="filterLoading = true"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-slate-900 font-semibold transition-colors">
                                Reset ke Semua Bulan
                            </a>
                        <?php elseif($hasExtraFilters): ?>
                            <a href="<?php echo e(route('company.analytics', ['tab' => $activeTab, 'year' => $selectedYear->year])); ?>"
                               @click="filterLoading = true"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-slate-900 font-semibold transition-colors">
                                Reset Filter
                            </a>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear): ?>
                <input type="hidden" name="year" value="<?php echo e($selectedYear->year); ?>">

                <!-- Month Strip -->
                <div class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-slate-100">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Filter Bulan</span>
                    <a href="<?php echo e(route('company.analytics', array_filter(['tab' => $activeTab, 'year' => $selectedYear->year, 'commodity' => $selectedCommodity, 'product' => $selectedProduct]))); ?>"
                       @click="filterLoading = true"
                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all <?php echo e($periodMode === 'all' ? 'bg-[#142B4A] text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'); ?>">
                        Semua Bulan
                    </a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mNum => $mLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('company.analytics', array_filter(['tab' => $activeTab, 'year' => $selectedYear->year, 'month' => $mNum, 'commodity' => $selectedCommodity, 'product' => $selectedProduct]))); ?>"
                           @click="filterLoading = true"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-all <?php echo e(($periodMode === 'single_month' && $selectedMonth === $mNum) ? 'bg-[#142B4A] text-white shadow-2xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border border-slate-200/70'); ?>">
                            <?php echo e(substr($mLabel, 0, 3)); ?>

                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <!-- Dynamic Filters: Rentang Bulan/Tanggal, Komoditas, Produk -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-3 pt-3 border-t border-slate-100 items-end">
                    <div class="lg:col-span-3 space-y-1">
                        <label for="analytics-commodity" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            Komoditas (Dinamis)
                        </label>
                        <select id="analytics-commodity"
                                name="commodity"
                                @change="submitFilters($el.form)"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-[#142B4A] focus:bg-white focus:outline-none">
                            <option value="">Semua Komoditas (Konsolidasi)</option>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ($filterOptions['commodities'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $comm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($comm['key']); ?>" <?php echo e($selectedCommodity === $comm['key'] ? 'selected' : ''); ?>>
                                    <?php echo e($comm['label']); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </select>
                    </div>

                    <div class="lg:col-span-3 space-y-1">
                        <label for="analytics-product" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            Produk (Dinamis)
                        </label>
                        <select id="analytics-product"
                                name="product"
                                @change="submitFilters($el.form)"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-[#142B4A] focus:bg-white focus:outline-none">
                            <option value="">Semua Produk</option>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ($filterOptions['products'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($prod['key']); ?>" <?php echo e($selectedProduct === $prod['key'] ? 'selected' : ''); ?>>
                                    <?php echo e($prod['label']); ?> (<?php echo e($prod['category']); ?>)
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </select>
                    </div>

                    <div class="lg:col-span-4 space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Rentang Periode</span>
                            <div class="flex items-center gap-1 text-[10px]">
                                <button type="button" @click="periodPickerMode = 'month_range'" :class="periodPickerMode === 'month_range' ? 'text-[#142B4A] font-bold underline' : 'text-slate-400 hover:text-slate-700'">Rentang Bulan</button>
                                <span class="text-slate-300">•</span>
                                <button type="button" @click="periodPickerMode = 'date_range'" :class="periodPickerMode === 'date_range' ? 'text-[#142B4A] font-bold underline' : 'text-slate-400 hover:text-slate-700'">Rentang Tanggal</button>
                            </div>
                        </div>

                        <div x-show="periodPickerMode !== 'date_range'" class="grid grid-cols-2 gap-2">
                            <select name="month_from" class="rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs text-slate-700 focus:border-[#142B4A] focus:outline-none">
                                <option value="">Dari Bulan...</option>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mNum => $mLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($mNum); ?>" <?php echo e($monthFrom === $mNum ? 'selected' : ''); ?>><?php echo e($mLabel); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </select>
                            <select name="month_to" class="rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs text-slate-700 focus:border-[#142B4A] focus:outline-none">
                                <option value="">Sampai Bulan...</option>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mNum => $mLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($mNum); ?>" <?php echo e($monthTo === $mNum ? 'selected' : ''); ?>><?php echo e($mLabel); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </select>
                        </div>

                        <div x-show="periodPickerMode === 'date_range'" x-cloak class="grid grid-cols-2 gap-2">
                            <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>"
                                   class="rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs text-slate-700 focus:border-[#142B4A] focus:outline-none">
                            <input type="date" name="date_to" value="<?php echo e($dateTo); ?>"
                                   class="rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-xs text-slate-700 focus:border-[#142B4A] focus:outline-none">
                        </div>
                    </div>

                    <div class="lg:col-span-2 flex items-center gap-2">
                        <button type="submit"
                                class="w-full px-3 py-1.5 rounded-lg bg-[#142B4A] hover:bg-[#1B355A] text-white text-xs font-bold transition-colors cursor-pointer">
                            Terapkan Filter
                        </button>
                    </div>
                </div>

                <!-- Inline Validation / Error Banner -->
                <div x-show="filterError" x-cloak class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700 font-semibold flex items-center justify-between">
                    <span x-text="filterError"></span>
                    <button type="button" @click="filterError = ''" class="text-rose-500 hover:text-rose-800">✕</button>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </form>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!($overviewData['has_years'] ?? true) && $activeTab !== 'comparison'): ?>
        <div class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center space-y-2">
            <h2 class="text-base font-bold text-slate-800">Belum Ada Tahun Operasional Terdaftar</h2>
            <p class="text-xs text-slate-500">Tambahkan tahun operasional dari Dasbor Utama untuk mulai memantau Analitik Perusahaan.</p>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 1: RINGKASAN TERPUSAT (8 SECTION EKSEKUTIF) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'overview' && ($overviewData['has_years'] ?? false)): ?>
        <?php
            $fin = $overviewData['financial_summary'] ?? [];
            $ops = $overviewData['operational_summary'] ?? [];
            $costSum = $overviewData['cost_summary'] ?? [];
            $marginSum = $overviewData['margin_summary'] ?? [];
            $attSum = $overviewData['attendance_summary'] ?? [];
            $borSum = $overviewData['borongan_summary'] ?? [];
            $pay = $overviewData['payroll_overview'] ?? [];
            $thrSum = $overviewData['thr_summary'] ?? [];
            $mealOv = $overviewData['meal_allowance_overview'] ?? [];
            $monthly = $overviewData['monthly_breakdown'] ?? [];
            $yearlyTrends = $overviewData['yearly_trends'] ?? [];

            $finHas = (bool) ($fin['has_data'] ?? false);
            $opsHas = (bool) ($ops['has_data'] ?? false);
            $costHas = (bool) ($costSum['has_data'] ?? false);
            $marginHas = (bool) ($marginSum['has_data'] ?? false);
            $attHas = (bool) ($attSum['has_data'] ?? false);
            $borHas = (bool) ($borSum['has_data'] ?? false);
            $payHas = (bool) ($pay['has_data'] ?? false);
            $thrHas = (bool) ($thrSum['has_data'] ?? false);
            $bankHas = (bool) ($fin['has_bank_data'] ?? false);

            $nettVal = (float) ($fin['total_nett'] ?? 0);
            $maxMonthFinBar = max(1.0, (float) collect($monthly)->max(fn ($m) => max($m['financial']['omset'], $m['financial']['margin'], $m['financial']['cost'] + $m['financial']['payroll'])));
            $maxMonthProdBar = max(1.0, (float) collect($monthly)->max(fn ($m) => max($m['operational']['rm_kg'], $m['operational']['finished_goods_kg'])));
        ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!($overviewData['has_data'] ?? false)): ?>
            <div class="bg-amber-50/70 border border-amber-200/80 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-amber-200/70 font-bold text-[10px] uppercase">Data Kosong</span>
                    <span>Belum ada transaksi Analisa maupun Payroll yang terisi untuk <strong><?php echo e($scopeLabel); ?></strong><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeCommodityText): ?> • <?php echo e($activeCommodityText); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeProductText): ?> • <?php echo e($activeProductText); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>. Seluruh metrik ditandai <em>Belum tersedia</em> agar tidak tertukar dengan nilai 0.</span>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <!-- SECTION 4: FINANCIAL SUMMARY + SEPARATE BRI/BNI BANK BALANCES -->
        <section class="space-y-3" aria-label="Financial Summary">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">4. Ringkasan Keuangan (Financial Summary)</h2>
                    <p class="text-xs text-slate-500">Konsolidasi Rank &amp; Payroll • Rumus Rank: <strong>Net Profit = Margin − Cost − Payroll</strong></p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="<?php echo e(route('company.analytics', array_merge(['tab' => 'financial'], $persistedQuery))); ?>" class="text-xs font-bold text-[#142B4A] hover:underline">Detail Keuangan →</a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3.5 items-stretch">
                <div class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Omzet (Revenue)</span>
                    <div class="text-lg font-black <?php echo e($finHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums">
                        <?php echo e($fmtRp($fin['total_omset'] ?? 0, $finHas)); ?>

                    </div>
                    <p class="text-[11px] text-slate-400">Rank!C2 / Margin!T16</p>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Margin</span>
                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-mono tabular-nums font-bold"><?php echo e($fmtPct($fin['margin_pct'] ?? 0, $finHas)); ?></span>
                    </div>
                    <div class="text-lg font-black <?php echo e($finHas ? 'text-emerald-700' : 'text-slate-400'); ?> font-mono tabular-nums">
                        <?php echo e($fmtRp($fin['total_margin'] ?? 0, $finHas)); ?>

                    </div>
                    <p class="text-[11px] text-slate-400">Gross Margin (Rank!C4)</p>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Cost</span>
                    <div class="text-lg font-black <?php echo e($finHas ? 'text-amber-700' : 'text-slate-400'); ?> font-mono tabular-nums">
                        <?php echo e($fmtRp($fin['total_cost'] ?? 0, $finHas)); ?>

                    </div>
                    <p class="text-[11px] text-slate-400">Cost!X22 (Non-Gaji)</p>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Total Payroll</span>
                    <div class="text-lg font-black <?php echo e(($finHas || $payHas) ? 'text-emerald-800' : 'text-slate-400'); ?> font-mono tabular-nums">
                        <?php echo e($fmtRp($fin['total_payroll'] ?? 0, $finHas || $payHas)); ?>

                    </div>
                    <p class="text-[11px] text-slate-400">Terbayar: <?php echo e($fmtRp($fin['total_payroll_paid'] ?? 0, $finHas || $payHas)); ?></p>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200/60 shadow-2xs flex flex-col justify-between gap-1.5"
                     title="Rumus Rank: Net Profit = Total Margin − Total Cost − Total Payroll (terpisah dari saldo BRI/BNI).">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Net Profit (Laba)</span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-mono tabular-nums font-bold"><?php echo e($fmtPct($fin['net_profit_margin_pct'] ?? 0, $finHas)); ?></span>
                    </div>
                    <div class="text-lg font-black <?php echo e($finHas ? ($nettVal < 0 ? 'text-rose-700' : 'text-[#142B4A]') : 'text-slate-400'); ?> font-mono tabular-nums">
                        <?php echo e($fmtRp($nettVal, $finHas)); ?>

                    </div>
                    <p class="text-[11px] text-slate-400">Margin − Cost − Payroll</p>
                </div>

                <!-- Separate Bank Card (BRI & BNI displayed distinctly from Profit!) -->
                <div class="bg-slate-50/90 p-4 rounded-xl border border-slate-200/80 shadow-2xs flex flex-col justify-between gap-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Saldo Bank (BRI &amp; BNI)</span>
                        <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-slate-500 text-[9px] font-bold uppercase">Terpisah</span>
                    </div>
                    <div class="text-base font-black <?php echo e($bankHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums">
                        <?php echo e($fmtRp($fin['total_bank'] ?? 0, $bankHas)); ?>

                    </div>
                    <div class="text-[11px] text-slate-600 font-mono tabular-nums flex flex-wrap gap-x-2">
                        <span>BRI: <?php echo e($bankHas ? number_format($fin['bank_bri'] ?? 0, 0, ',', '.') : '—'); ?></span>
                        <span>•</span>
                        <span>BNI: <?php echo e($bankHas ? number_format($fin['bank_bni'] ?? 0, 0, ',', '.') : '—'); ?></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 1 (PRODUCTION) & SECTION 2 (COST) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-stretch">
            <!-- 1. PRODUCTION SUMMARY -->
            <section class="xl:col-span-7 bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">1. Ringkasan Produksi (Analisa)</h2>
                        <p class="text-xs text-slate-500">Raw Material, Fillet, Finished Goods, Side Products, Timbunan, Treat &amp; Rendemen</p>
                    </div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear): ?>
                        <a href="<?php echo e(route('company.analytics', array_merge(['tab' => 'operational'], $persistedQuery))); ?>"
                           class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#142B4A] text-xs font-bold whitespace-nowrap">
                            Detail Produksi →
                        </a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 items-stretch">
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Total Raw Material (RM)</span>
                        <div class="text-base font-black <?php echo e($opsHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($ops['total_rm_kg'] ?? 0, $opsHas)); ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Total Finished Goods</span>
                        <div class="text-base font-black <?php echo e($opsHas ? 'text-[#142B4A]' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($ops['total_finished_goods_kg'] ?? 0, $opsHas)); ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Total Fillet</span>
                        <div class="text-base font-black <?php echo e($opsHas ? 'text-emerald-700' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($ops['total_fillet_kg'] ?? 0, $opsHas)); ?></div>
                        <p class="text-[10px] text-slate-400 font-mono">Rendemen Fillet: <?php echo e($fmtPct($ops['rendemen_fillet_pct'] ?? 0, $opsHas)); ?></p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Total Side Products</span>
                        <div class="text-base font-black <?php echo e($opsHas ? 'text-slate-800' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($ops['total_side_product_kg'] ?? 0, $opsHas)); ?></div>
                        <p class="text-[10px] text-slate-400">Belly, Tetelan, Kulit</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Timbunan</span>
                        <div class="text-base font-black <?php echo e($opsHas ? 'text-slate-800' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($ops['total_timbunan_kg'] ?? 0, $opsHas)); ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Treat (%)</span>
                        <div class="text-base font-black <?php echo e(($opsHas && ($ops['treat_pct'] ?? 0) > 0) ? 'text-slate-800' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtPct($ops['treat_pct'] ?? 0, $opsHas && ($ops['treat_pct'] ?? 0) > 0)); ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-teal-50/60 border border-teal-200/70 space-y-1 sm:col-span-2 lg:col-span-2">
                        <span class="text-[10px] font-bold uppercase text-teal-800">Production Yield (Total Rendemen)</span>
                        <div class="text-lg font-black <?php echo e($opsHas ? 'text-teal-700' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($opsHas ? $fmtPct($ops['total_rendemen_pct'] ?? 0, true, 2) : 'Belum tersedia'); ?></div>
                        <p class="text-[10px] text-teal-700/80">Rasio output produksi terhadap input Raw Material</p>
                    </div>
                </div>
            </section>

            <!-- 2. COST SUMMARY -->
            <section class="xl:col-span-5 bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">2. Ringkasan Biaya (Cost)</h2>
                        <p class="text-xs text-slate-500">Total Production, Supporting Material, Operational, Utility &amp; Other</p>
                    </div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selectedYear && ($monthly[0]['links']['cost'] ?? null)): ?>
                        <a href="<?php echo e($monthly[0]['links']['cost']); ?>"
                           class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold whitespace-nowrap">
                            Buka Cost →
                        </a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200/70 flex items-center justify-between">
                        <span class="font-bold text-amber-900 uppercase text-[11px]">Total Production Cost</span>
                        <span class="text-lg font-black <?php echo e($costHas ? 'text-amber-800' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtRp($costSum['total_production_cost'] ?? 0, $costHas)); ?></span>
                    </div>

                    <?php
                        $costCategories = [
                            ['label' => 'Supporting Material Cost (MC, PB, Kimia)', 'val' => $costSum['supporting_material_cost'] ?? 0],
                            ['label' => 'Operational Cost (Transport, Ops, Perawatan)', 'val' => $costSum['operational_cost'] ?? 0],
                            ['label' => 'Utility Cost (Listrik, Air, Es, Solar)', 'val' => $costSum['utility_cost'] ?? 0],
                            ['label' => 'Other Expenses (Penitipan CS, Sewa, Lainnya)', 'val' => $costSum['other_expenses'] ?? 0],
                        ];
                        $costBase = max(1.0, (float) ($costSum['total_production_cost'] ?? 0));
                    ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $costCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $ccPct = $costHas && $costBase > 0 ? min(100, round(((float) $cc['val'] / $costBase) * 100, 1)) : 0; ?>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600 font-medium"><?php echo e($cc['label']); ?></span>
                                <span class="font-mono tabular-nums font-bold <?php echo e($costHas ? 'text-slate-800' : 'text-slate-400'); ?>"><?php echo e($fmtRp($cc['val'], $costHas)); ?></span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-amber-600" style="width: <?php echo e($ccPct); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </section>
        </div>

        <!-- SECTION 3: MARGIN SUMMARY + BREAKDOWN BY PRODUCT & COMMODITY -->
        <section class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-bold text-slate-900">3. Ringkasan Margin &amp; Breakdown Produk / Komoditas</h2>
                    <p class="text-xs text-slate-500">Sales Value, Raw Material Value, Total Margin, dan sebaran dinamis per produk &amp; komoditas</p>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs font-mono tabular-nums">
                    <div><span class="font-sans text-slate-500">Sales:</span> <strong class="<?php echo e($marginHas ? 'text-slate-900' : 'text-slate-400'); ?>"><?php echo e($fmtRp($marginSum['total_sales_value'] ?? 0, $marginHas)); ?></strong></div>
                    <div><span class="font-sans text-slate-500">RM Value:</span> <strong class="<?php echo e($marginHas ? 'text-slate-700' : 'text-slate-400'); ?>"><?php echo e($fmtRp($marginSum['total_raw_material_value'] ?? 0, $marginHas)); ?></strong></div>
                    <div><span class="font-sans text-slate-500">Margin:</span> <strong class="<?php echo e($marginHas ? 'text-emerald-700' : 'text-slate-400'); ?>"><?php echo e($fmtRp($marginSum['total_margin'] ?? 0, $marginHas)); ?></strong> <span class="text-emerald-600">(<?php echo e($fmtPct($marginSum['margin_pct'] ?? 0, $marginHas)); ?>)</span></div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Margin by Commodity -->
                <div class="lg:col-span-5 rounded-xl border border-slate-200/70 overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-600">
                        Breakdown per Komoditas
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs tabular-nums">
                            <thead class="bg-slate-50/50 border-b border-slate-100 text-[10px] uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Komoditas</th>
                                    <th class="px-3 py-2 text-right">Sales (Rp)</th>
                                    <th class="px-3 py-2 text-right">Margin (Rp)</th>
                                    <th class="px-3 py-2 text-right">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = ($marginSum['by_commodity'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cb): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr>
                                        <td class="px-3 py-2.5 font-semibold text-slate-800"><?php echo e($cb['label']); ?></td>
                                        <td class="px-3 py-2.5 text-right font-mono"><?php echo e(number_format($cb['sales_value'], 0, ',', '.')); ?></td>
                                        <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-700"><?php echo e(number_format($cb['margin'], 0, ',', '.')); ?></td>
                                        <td class="px-3 py-2.5 text-right font-mono text-slate-600"><?php echo e(number_format($cb['margin_pct'], 1, ',', '.')); ?>%</td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="4" class="px-3 py-5 text-center text-slate-400">Belum ada breakdown komoditas tercatat pada periode ini.</td>
                                    </tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Margin by Product -->
                <div class="lg:col-span-7 rounded-xl border border-slate-200/70 overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-600">
                        Breakdown per Produk / Ukuran
                    </div>
                    <div class="overflow-x-auto max-h-64">
                        <table class="w-full text-left text-xs tabular-nums">
                            <thead class="bg-slate-50/50 border-b border-slate-100 text-[10px] uppercase text-slate-500 sticky top-0">
                                <tr>
                                    <th class="px-3 py-2">Produk</th>
                                    <th class="px-3 py-2">Kategori</th>
                                    <th class="px-3 py-2 text-right">Volume (Kg)</th>
                                    <th class="px-3 py-2 text-right">Sales Value (Rp)</th>
                                    <th class="px-3 py-2 text-right">Share</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = ($marginSum['by_product'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pb): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr>
                                        <td class="px-3 py-2 font-semibold text-slate-800"><?php echo e($pb['label']); ?></td>
                                        <td class="px-3 py-2 text-[11px] text-slate-500"><?php echo e($pb['category']); ?></td>
                                        <td class="px-3 py-2 text-right font-mono text-slate-700"><?php echo e($pb['kg'] > 0 ? number_format($pb['kg'], 1, ',', '.') : '—'); ?></td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-slate-900"><?php echo e($pb['sales_value'] > 0 ? number_format($pb['sales_value'], 0, ',', '.') : '—'); ?></td>
                                        <td class="px-3 py-2 text-right font-mono text-emerald-700"><?php echo e($pb['sales_value'] > 0 ? number_format($pb['sales_share_pct'], 1, ',', '.') . '%' : '—'); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="5" class="px-3 py-5 text-center text-slate-400">Belum ada produk dengan penjualan atau output tercatat pada periode ini.</td>
                                    </tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isOwner() && !empty($pay)): ?>
            <!-- SECTIONS 5, 6, 7, 8: ATTENDANCE, BORONGAN, PAYROLL, THR -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                <!-- 5. ATTENDANCE SUMMARY -->
                <section class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">5. Ringkasan Absensi (Attendance)</h2>
                            <p class="text-xs text-slate-500">Hadir, Absen, Bongkar/Muat &amp; Lembur dari lembar Absensi Payroll</p>
                        </div>
                        <a href="<?php echo e(route('company.analytics', array_merge(['tab' => 'payroll'], $persistedQuery))); ?>" class="text-xs font-bold text-emerald-700 hover:underline whitespace-nowrap">Detail SDM →</a>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-xl bg-emerald-50/40 border border-emerald-200/70 space-y-1">
                            <span class="text-[10px] font-bold uppercase text-emerald-800">Total Hadir</span>
                            <div class="text-lg font-black <?php echo e($attHas ? 'text-emerald-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtNum($attSum['total_attendance'] ?? 0, $attHas)); ?></div>
                            <p class="text-[10px] text-slate-500">Hari efektif (<?php echo e($fmtPct($attSum['attendance_rate_pct'] ?? 0, $attHas)); ?>)</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Total Absen</span>
                            <div class="text-lg font-black <?php echo e($attHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtNum($attSum['total_absences'] ?? 0, $attHas)); ?></div>
                            <p class="text-[10px] text-slate-400"><?php echo e($attSum['tracked_employees_count'] ?? 0); ?> karyawan</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Bongkar &amp; Muat</span>
                            <div class="text-lg font-black <?php echo e($attHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtNum($attSum['total_loading_unloading'] ?? 0, $attHas)); ?></div>
                            <p class="text-[10px] text-slate-400">B: <?php echo e($attHas ? ($attSum['total_bongkar'] ?? 0) : '—'); ?> • M: <?php echo e($attHas ? ($attSum['total_muat'] ?? 0) : '—'); ?></p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-1">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Total Lembur</span>
                            <div class="text-lg font-black <?php echo e($attHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtNum($attSum['total_all_overtime'] ?? 0, $attHas)); ?></div>
                            <p class="text-[10px] text-slate-400">L: <?php echo e($attHas ? ($attSum['total_lembur'] ?? 0) : '—'); ?> • OT: <?php echo e($attHas ? ($attSum['total_overtime'] ?? 0) : '—'); ?></p>
                        </div>
                    </div>
                </section>

                <!-- 6. PIECEWORK (BORONGAN) SUMMARY -->
                <section class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">6. Ringkasan Borongan (Piecework)</h2>
                            <p class="text-xs text-slate-500">Output (Kg), Output per Kelompok, Total Bayar &amp; Rata-rata Output</p>
                        </div>
                        <span class="text-[11px] font-mono text-slate-500"><?php echo e($borSum['batches_count'] ?? 0); ?> Batch</span>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="p-3 rounded-xl bg-emerald-50/40 border border-emerald-200/70 space-y-0.5">
                            <span class="text-[10px] font-bold uppercase text-emerald-800">Total Output</span>
                            <div class="text-base font-black <?php echo e($borHas ? 'text-emerald-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($borSum['total_output_kg'] ?? 0, $borHas)); ?></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-0.5">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Total Bayar (Upah)</span>
                            <div class="text-base font-black <?php echo e($borHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtRp($borSum['total_payable_wage'] ?? 0, $borHas)); ?></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-0.5">
                            <span class="text-[10px] font-bold uppercase text-slate-500">Rata-rata / Kelompok</span>
                            <div class="text-base font-black <?php echo e($borHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtKg($borSum['average_output_per_group'] ?? 0, $borHas)); ?></div>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-slate-200/70">
                        <table class="w-full text-left text-xs tabular-nums">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Kelompok Pekerja</th>
                                    <th class="px-3 py-2 text-right">Output (Kg)</th>
                                    <th class="px-3 py-2 text-right">Total Bayar (Rp)</th>
                                    <th class="px-3 py-2 text-right">Terbayar (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = ($borSum['worker_groups'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr>
                                        <td class="px-3 py-2 font-semibold text-slate-800"><?php echo e($wg['worker_name']); ?></td>
                                        <td class="px-3 py-2 text-right font-mono"><?php echo e($wg['output_kg'] > 0 ? number_format($wg['output_kg'], 1, ',', '.') : '—'); ?></td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-slate-800"><?php echo e($wg['payable_wage'] > 0 ? number_format($wg['payable_wage'], 0, ',', '.') : '—'); ?></td>
                                        <td class="px-3 py-2 text-right font-mono text-emerald-700"><?php echo e($wg['paid_wage'] > 0 ? number_format($wg['paid_wage'], 0, ',', '.') : '—'); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="4" class="px-3 py-4 text-center text-slate-400">Belum ada catatan borongan pada periode ini.</td>
                                    </tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <!-- 7. PAYROLL SUMMARY + 8. THR SUMMARY -->
            <div class="bg-white p-6 rounded-xl border border-slate-200/60 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/80 flex items-center justify-center text-emerald-700 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">7. Ringkasan Penggajian (Payroll) &amp; 8. THR — <?php echo e($scopeLabel); ?></h3>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[10px] font-bold uppercase">
                                    Modul Payroll
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Terpisah dari biaya operasional Analisa untuk mencegah penghitungan ganda</p>
                        </div>
                    </div>
                    <a href="<?php echo e(route('company.analytics', array_merge(['tab' => 'payroll'], $persistedQuery))); ?>"
                       class="px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-2xs shrink-0 self-start sm:self-center whitespace-nowrap">
                        Buka Analitik Payroll →
                    </a>
                </div>

                <!-- Row A: Existing 3 cards (keeps Total Biaya Payroll / Jumlah Karyawan / Status Penggajian test contract) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
                    <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/70 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Total Biaya Payroll</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-emerald-200/80 text-[10px] font-mono">Tercatat</span>
                        </div>
                        <div class="text-xl font-black <?php echo e($payHas ? 'text-emerald-900' : 'text-slate-400'); ?> font-mono tabular-nums">
                            <?php echo e($fmtRp($pay['total_payroll_cost'] ?? 0, $payHas)); ?>

                        </div>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-600 tabular-nums">
                            <span>Gaji Pokok: Rp <?php echo e(number_format($pay['total_base_salary'] ?? 0, 0, ',', '.')); ?></span>
                            <span>•</span>
                            <span>Bonus: Rp <?php echo e(number_format($pay['total_bonuses'] ?? 0, 0, ',', '.')); ?></span>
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
                            Bongkar/Muat: <span class="font-mono">Rp <?php echo e(number_format($pay['total_loading_unloading_payments'] ?? 0, 0, ',', '.')); ?></span> • Lembur: <span class="font-mono">Rp <?php echo e(number_format($pay['total_overtime_payments'] ?? 0, 0, ',', '.')); ?></span> • Potongan: <span class="font-mono">Rp <?php echo e(number_format($pay['total_deductions'] ?? 0, 0, ',', '.')); ?></span>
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
                            Terbayar: <span class="text-emerald-700"><?php echo e($fmtRp($pay['total_payroll_paid'] ?? 0, $payHas)); ?></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] tabular-nums">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100/80 text-emerald-800 border border-emerald-200 font-semibold">Paid: <?php echo e($pay['paid_records_count'] ?? 0); ?></span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-100/80 text-amber-800 border border-amber-200 font-semibold">Pending: <?php echo e($pay['pending_records_count'] ?? 0); ?></span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-semibold">Unpaid: <?php echo e($pay['unpaid_records_count'] ?? 0); ?></span>
                        </div>
                    </div>
                </div>

                <!-- 8. THR Summary Strip -->
                <div class="pt-4 border-t border-slate-100 grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-0.5">
                        <span class="text-[10px] font-bold uppercase text-slate-500">8. Kewajiban THR</span>
                        <div class="text-base font-black <?php echo e($thrHas ? 'text-slate-900' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtRp($thrSum['total_thr_obligations'] ?? 0, $thrHas)); ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 space-y-0.5">
                        <span class="text-[10px] font-bold uppercase text-slate-500">Karyawan Eligible THR</span>
                        <div class="text-base font-black text-slate-900 font-mono tabular-nums"><?php echo e(number_format($thrSum['eligible_employees_count'] ?? 0, 0, ',', '.')); ?> <span class="text-xs font-sans font-normal text-slate-500">Orang</span></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-emerald-50/40 border border-emerald-200/70 space-y-0.5">
                        <span class="text-[10px] font-bold uppercase text-emerald-800">Total THR Terbayar</span>
                        <div class="text-base font-black <?php echo e($thrHas ? 'text-emerald-700' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtRp($thrSum['total_thr_paid'] ?? 0, $thrHas)); ?></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-50/40 border border-amber-200/70 space-y-0.5">
                        <span class="text-[10px] font-bold uppercase text-amber-800">Sisa / Outstanding THR</span>
                        <div class="text-base font-black <?php echo e($thrHas ? 'text-amber-800' : 'text-slate-400'); ?> font-mono tabular-nums"><?php echo e($fmtRp($thrSum['outstanding_thr_payments'] ?? 0, $thrHas)); ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <!-- Ringkasan Uang Makan (Preserved Separated Card) -->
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
                <a href="<?php echo e(route('company.analytics', array_merge(['tab' => 'meal_allowance'], $persistedQuery))); ?>"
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
                    </p>
                </div>
            </div>
        </div>

        <!-- Historical Financial & Production Charts (Meaningful Jan-Dec / Multi-Year Comparison) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Tren Keuangan Bulanan (<?php echo e($scopeLabel); ?>)</h3>
                        <p class="text-xs text-slate-500">Omzet vs Gross Margin vs Biaya Operasional + Payroll (Jan–Des)</p>
                    </div>
                    <div class="flex items-center gap-3 text-[10px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#142B4A] inline-block"></span> Omzet</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-600 inline-block"></span> Margin</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-amber-500 inline-block"></span> Cost+Payroll</span>
                    </div>
                </div>
                <div class="h-48 flex items-end gap-1.5 pt-4 border-b border-slate-200 px-1">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthly; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $hOmset = round(($m['financial']['omset'] / $maxMonthFinBar) * 100, 1);
                            $hMargin = round((max(0, $m['financial']['margin']) / $maxMonthFinBar) * 100, 1);
                            $hExp = round((($m['financial']['cost'] + $m['financial']['payroll']) / $maxMonthFinBar) * 100, 1);
                        ?>
                        <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end" title="<?php echo e($m['name']); ?>: Omzet Rp <?php echo e(number_format($m['financial']['omset'], 0, ',', '.')); ?> | Margin Rp <?php echo e(number_format($m['financial']['margin'], 0, ',', '.')); ?> | Nett Rp <?php echo e(number_format($m['financial']['nett'], 0, ',', '.')); ?>">
                            <div class="w-full flex items-end justify-center gap-0.5 h-40">
                                <div class="w-2 rounded-t bg-[#142B4A]" style="height: <?php echo e($m['financial']['omset'] > 0 ? max(3, $hOmset) : 0); ?>%"></div>
                                <div class="w-2 rounded-t bg-emerald-600" style="height: <?php echo e($m['financial']['margin'] > 0 ? max(3, $hMargin) : 0); ?>%"></div>
                                <div class="w-2 rounded-t bg-amber-500" style="height: <?php echo e(($m['financial']['cost'] + $m['financial']['payroll']) > 0 ? max(3, $hExp) : 0); ?>%"></div>
                            </div>
                            <span class="text-[10px] font-mono text-slate-500"><?php echo e(substr($m['name'], 0, 3)); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Tren Produksi Bulanan (<?php echo e($scopeLabel); ?>)</h3>
                        <p class="text-xs text-slate-500">Perbandingan volume Raw Material vs Finished Goods (Kg)</p>
                    </div>
                    <div class="flex items-center gap-3 text-[10px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-slate-600 inline-block"></span> RM (Kg)</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-teal-600 inline-block"></span> Finished Goods (Kg)</span>
                    </div>
                </div>
                <div class="h-48 flex items-end gap-1.5 pt-4 border-b border-slate-200 px-1">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthly; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $hRmKg = round(($m['operational']['rm_kg'] / $maxMonthProdBar) * 100, 1);
                            $hFgKg = round(($m['operational']['finished_goods_kg'] / $maxMonthProdBar) * 100, 1);
                        ?>
                        <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end" title="<?php echo e($m['name']); ?>: RM <?php echo e(number_format($m['operational']['rm_kg'], 1, ',', '.')); ?> Kg | FG <?php echo e(number_format($m['operational']['finished_goods_kg'], 1, ',', '.')); ?> Kg">
                            <div class="w-full flex items-end justify-center gap-0.5 h-40">
                                <div class="w-2.5 rounded-t bg-slate-600" style="height: <?php echo e($m['operational']['rm_kg'] > 0 ? max(3, $hRmKg) : 0); ?>%"></div>
                                <div class="w-2.5 rounded-t bg-teal-600" style="height: <?php echo e($m['operational']['finished_goods_kg'] > 0 ? max(3, $hFgKg) : 0); ?>%"></div>
                            </div>
                            <span class="text-[10px] font-mono text-slate-500"><?php echo e(substr($m['name'], 0, 3)); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Monthly Performance & MoM Table with Drill-Down Links -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-3 flex-wrap">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Performa Bulanan &amp; MoM (<?php echo e($scopeLabel); ?>)</h3>
                    <p class="text-xs text-slate-500">Rekap hasil akhir bulanan Analisa &amp; Payroll beserta tautan langsung ke lembar kerja sumber</p>
                </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!($overviewData['has_data'] ?? false)): ?>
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
                            <th class="px-4 py-3.5 text-right">Margin (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Cost (Rp)</th>
                            <th class="px-4 py-3.5 text-right text-emerald-700">Payroll (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3.5 text-right">MoM Laba</th>
                            <th class="px-4 py-3.5 text-right">RM / FG (Kg)</th>
                            <th class="px-4 py-3.5 text-center">Sumber Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono tabular-nums">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthly; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $mHas = (bool) ($m['has_data'] ?? false);
                                $momNett = $m['mom']['nett_mom_pct'] ?? null;
                            ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5 font-sans font-bold text-slate-800"><?php echo e($m['name']); ?></td>
                                <td class="px-4 py-3.5 text-right text-slate-700"><?php echo e($m['financial']['omset'] > 0 ? number_format($m['financial']['omset'], 0, ',', '.') : ($mHas ? '0' : '—')); ?></td>
                                <td class="px-4 py-3.5 text-right font-bold text-emerald-700"><?php echo e($m['financial']['margin'] != 0 ? number_format($m['financial']['margin'], 0, ',', '.') : ($mHas ? '0' : '—')); ?></td>
                                <td class="px-4 py-3.5 text-right text-amber-700"><?php echo e($m['financial']['cost'] > 0 ? number_format($m['financial']['cost'], 0, ',', '.') : ($mHas ? '0' : '—')); ?></td>
                                <td class="px-4 py-3.5 text-right font-semibold text-emerald-700"><?php echo e($m['financial']['payroll'] > 0 ? number_format($m['financial']['payroll'], 0, ',', '.') : ($mHas ? '0' : '—')); ?></td>
                                <td class="px-4 py-3.5 text-right font-black <?php echo e($m['financial']['nett'] < 0 ? 'text-rose-700' : 'text-[#142B4A]'); ?>">
                                    <?php echo e($m['financial']['nett'] != 0 ? number_format($m['financial']['nett'], 0, ',', '.') : ($mHas ? '0' : '—')); ?>

                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($momNett === null): ?>
                                        <span class="text-slate-400">—</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($momNett >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'); ?>">
                                            <?php echo e($momNett >= 0 ? '+' : ''); ?><?php echo e(number_format($momNett, 1, ',', '.')); ?>%
                                        </span>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-right text-slate-600">
                                    <?php echo e($m['operational']['rm_kg'] > 0 ? number_format($m['operational']['rm_kg'], 0, ',', '.') . ' / ' . number_format($m['operational']['finished_goods_kg'], 0, ',', '.') : '—'); ?>

                                </td>
                                <td class="px-4 py-3.5 text-center font-sans">
                                    <div class="inline-flex items-center gap-1.5 text-[11px] font-bold">
                                        <a href="<?php echo e($m['links']['analisa']); ?>" class="text-[#142B4A] hover:underline">Analisa</a>
                                        <span class="text-slate-300">•</span>
                                        <a href="<?php echo e($m['links']['payroll']); ?>" class="text-emerald-700 hover:underline">Payroll</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 2: ANALITIK KEUANGAN -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'financial' && ($overviewData['has_years'] ?? false)): ?>
        <?php
            $fin = $financialData['financial_summary'] ?? [];
            $marginSum = $financialData['margin_summary'] ?? [];
            $costSum = $financialData['cost_summary'] ?? [];
            $monthly = $financialData['monthly_breakdown'] ?? [];
            $finHas = (bool) ($fin['has_data'] ?? false);
            $bankHas = (bool) ($fin['has_bank_data'] ?? false);
        ?>

        <!-- Consolidated Recognition Notice -->
        <div class="bg-white border border-slate-200/60 shadow-2xs rounded-xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#142B4A] text-white text-[10px] font-bold uppercase tracking-wider">
                        Aturan Rank &amp; Keuangan Konsolidasi
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold uppercase">
                        Anti-Double-Counting Aktif
                    </span>
                </div>
                <p class="text-sm font-bold text-slate-900">
                    Laba Bersih (Rank!C7) = Gross Margin − Biaya Operasional (Cost!X22) − Payroll Tercatat
                </p>
                <p class="text-xs text-slate-500">
                    Saldo Bank (BRI &amp; BNI) serta pengeluaran Uang Makan disajikan terpisah dari perhitungan Laba Bersih agar konsisten dengan rumus asli Rank workbook.
                </p>
            </div>
            <div class="shrink-0 bg-slate-50 rounded-xl border border-slate-200/80 px-4 py-3 text-xs space-y-1">
                <div class="text-slate-500">Laba Bersih Berbasis Kas (Payroll Terbayar):</div>
                <div class="text-base font-black text-emerald-700 font-mono tabular-nums">
                    <?php echo e($fmtRp($fin['total_nett_cash'] ?? 0, $finHas)); ?>

                </div>
            </div>
        </div>

        <!-- Separated Operational vs Payroll vs Bank vs Uang Makan Breakdown Cards -->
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
                <p class="text-xs text-slate-500">Supporting: Rp <?php echo e(number_format($costSum['supporting_material_cost'] ?? 0, 0, ',', '.')); ?> • Utility: Rp <?php echo e(number_format($costSum['utility_cost'] ?? 0, 0, ',', '.')); ?></p>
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

            <div class="bg-slate-50 p-5 rounded-xl border border-slate-200/80 shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Saldo Kas/Bank Terpisah</span>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-500 font-bold">Non-Laba</span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                    Rp <?php echo e(number_format($fin['total_bank'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-xs text-slate-600 font-mono tabular-nums">
                    BRI: Rp <?php echo e(number_format($fin['bank_bri'] ?? 0, 0, ',', '.')); ?> • BNI: Rp <?php echo e(number_format($fin['bank_bni'] ?? 0, 0, ',', '.')); ?>

                </p>
            </div>
        </div>

        <!-- Consolidated Monthly Financial Ledger Table -->
        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Buku Besar Finansial Konsolidasi (<?php echo e($scopeLabel); ?>)</h3>
                    <p class="text-xs text-slate-500">Memisahkan biaya produksi Analisa, beban Payroll tercatat vs terbayar, Laba Bersih (Margin − Cost − Payroll), dan saldo Bank (BRI/BNI)</p>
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
                            <th class="px-4 py-3 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3 text-right">BRI / BNI / Total Bank</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $monthly; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 font-sans font-bold text-slate-800"><?php echo e($m['name']); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($m['financial']['omset'] > 0 ? number_format($m['financial']['omset'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right text-slate-600"><?php echo e($m['financial']['rm'] > 0 ? number_format($m['financial']['rm'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700"><?php echo e($m['financial']['margin'] != 0 ? number_format($m['financial']['margin'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right text-amber-700"><?php echo e($m['financial']['cost'] > 0 ? number_format($m['financial']['cost'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right text-emerald-700 font-semibold"><?php echo e($m['financial']['payroll'] > 0 ? number_format($m['financial']['payroll'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right text-teal-700"><?php echo e($m['financial']['payroll_paid'] > 0 ? number_format($m['financial']['payroll_paid'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right font-black <?php echo e($m['financial']['nett'] < 0 ? 'text-rose-700' : 'text-[#142B4A]'); ?>">
                                    <?php echo e($m['financial']['nett'] != 0 ? number_format($m['financial']['nett'], 0, ',', '.') : '—'); ?>

                                </td>
                                <td class="px-4 py-3 text-right text-slate-700">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($m['financial']['bank'] ?? 0) > 0 || ($m['financial']['bank_bri'] ?? 0) > 0 || ($m['financial']['bank_bni'] ?? 0) > 0): ?>
                                        <?php echo e(number_format($m['financial']['bank_bri'] ?? 0, 0, ',', '.')); ?> / <?php echo e(number_format($m['financial']['bank_bni'] ?? 0, 0, ',', '.')); ?> / <strong><?php echo e(number_format($m['financial']['bank'], 0, ',', '.')); ?></strong>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                    <tfoot class="bg-slate-100/80 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td class="px-4 py-3.5 font-sans">TOTAL <?php echo e($selectedMonth ? strtoupper($monthOptions[$selectedMonth] ?? '') : 'PERIODE'); ?></td>
                            <td class="px-4 py-3.5 text-right"><?php echo e(number_format($fin['total_omset'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right"><?php echo e(number_format($fin['total_rm'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-emerald-700"><?php echo e(number_format($fin['total_margin'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-amber-700"><?php echo e(number_format($fin['total_cost'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-emerald-800"><?php echo e(number_format($fin['total_payroll'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-teal-700"><?php echo e(number_format($fin['total_payroll_paid'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right text-[#142B4A]"><?php echo e(number_format($fin['total_nett'] ?? 0, 0, ',', '.')); ?></td>
                            <td class="px-4 py-3.5 text-right"><?php echo e(number_format($fin['total_bank'] ?? 0, 0, ',', '.')); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- TAB 3: ANALITIK OPERASIONAL -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'operational' && ($overviewData['has_years'] ?? false)): ?>
        <?php
            $ops = $operationalData['operational_summary'] ?? [];
            $costSum = $operationalData['cost_summary'] ?? [];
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
                <p class="text-xs text-slate-500 tabular-nums">Rasio fillet terhadap bahan baku: <strong><?php echo e($ops['rendemen_fillet_pct'] ?? 0); ?>%</strong> • Treat: <strong><?php echo e($ops['treat_pct'] ?? 0); ?>%</strong></p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Finished Goods, Side Produk &amp; Timbunan</span>
                <div class="text-2xl font-black text-[#142B4A] font-mono tabular-nums">
                    <?php echo e(number_format($ops['total_finished_goods_kg'] ?? 0, 1, ',', '.')); ?> <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500 tabular-nums">Side Produk: <strong><?php echo e(number_format($ops['total_side_product_kg'] ?? 0, 1, ',', '.')); ?> Kg</strong> • Timbunan: <strong><?php echo e(number_format($ops['total_timbunan_kg'] ?? 0, 1, ',', '.')); ?> Kg</strong> • Rendemen: <strong><?php echo e($ops['total_rendemen_pct'] ?? 0); ?>%</strong></p>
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

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono tabular-nums">
                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-amber-800 uppercase">Supporting Material Cost</span>
                    <div class="font-bold text-slate-900">Rp <?php echo e(number_format($costSum['supporting_material_cost'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-amber-800 uppercase">Operational Cost</span>
                    <div class="font-bold text-slate-900">Rp <?php echo e(number_format($costSum['operational_cost'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-amber-800 uppercase">Utility Cost</span>
                    <div class="font-bold text-slate-900">Rp <?php echo e(number_format($costSum['utility_cost'] ?? 0, 0, ',', '.')); ?></div>
                </div>
                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-amber-800 uppercase">Other Expenses</span>
                    <div class="font-bold text-slate-900">Rp <?php echo e(number_format($costSum['other_expenses'] ?? 0, 0, ',', '.')); ?></div>
                </div>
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
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'payroll' && $user->isOwner() && ($overviewData['has_years'] ?? false)): ?>
        <?php
            $pSum = $payrollData['summary'] ?? [];
            $attSum = $payrollData['attendance_summary'] ?? [];
            $borSum = $payrollData['borongan_summary'] ?? [];
            $thrSum = $payrollData['thr_summary'] ?? [];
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
                    Gaji Pokok: <strong>Rp <?php echo e(number_format($pSum['total_base_salary'] ?? 0, 0, ',', '.')); ?></strong> • Terbayar: <strong class="text-emerald-700">Rp <?php echo e(number_format($pSum['total_payroll_paid'] ?? 0, 0, ',', '.')); ?></strong> • Belum: <strong class="text-amber-700">Rp <?php echo e(number_format($pSum['total_payroll_unpaid'] ?? 0, 0, ',', '.')); ?></strong>
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Absensi &amp; Jumlah Karyawan</span>
                    <span class="text-emerald-700 font-mono">SDM</span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono tabular-nums">
                    <?php echo e(number_format($pSum['employee_count'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Hadir: <strong><?php echo e($attSum['total_attendance'] ?? 0); ?></strong> • Absen: <strong><?php echo e($attSum['total_absences'] ?? 0); ?></strong> • Bongkar/Muat: <strong><?php echo e($attSum['total_loading_unloading'] ?? 0); ?></strong> • Lembur: <strong><?php echo e($attSum['total_all_overtime'] ?? 0); ?></strong>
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
                    <span>Total Bonus &amp; Tugas</span>
                    <span class="text-teal-700 font-mono">BONUS</span>
                </div>
                <div class="text-2xl font-black text-teal-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_bonuses'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Bongkar/Muat: Rp <?php echo e(number_format($pSum['total_loading_unloading_payments'] ?? 0, 0, ',', '.')); ?> • Lembur: Rp <?php echo e(number_format($pSum['total_overtime_payments'] ?? 0, 0, ',', '.')); ?>

                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Borongan &amp; Potongan Absensi</span>
                    <span class="text-slate-600 font-mono">BORONGAN</span>
                </div>
                <div class="text-2xl font-black text-slate-800 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_attendance_deductions'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    Output Borongan: <strong><?php echo e(number_format($borSum['total_output_kg'] ?? 0, 1, ',', '.')); ?> Kg</strong> • Total Upah: <strong>Rp <?php echo e(number_format($borSum['total_payable_wage'] ?? 0, 0, ',', '.')); ?></strong>
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-500 font-bold uppercase tracking-wider">
                    <span>Total THR (<?php echo e($thrSum['eligible_employees_count'] ?? 0); ?> Eligible)</span>
                    <span class="text-emerald-700 font-mono">THR</span>
                </div>
                <div class="text-2xl font-black text-emerald-700 font-mono tabular-nums">
                    Rp <?php echo e(number_format($pSum['total_thr'] ?? 0, 0, ',', '.')); ?>

                </div>
                <p class="text-[11px] text-slate-500 tabular-nums">
                    THR Terbayar: Rp <?php echo e(number_format($pSum['thr_paid'] ?? 0, 0, ',', '.')); ?> • Sisa: Rp <?php echo e(number_format($pSum['thr_unpaid'] ?? 0, 0, ',', '.')); ?>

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
                                <td class="px-4 py-3 text-right text-slate-600"><?php echo e($emp['total_deductions'] > 0 ? '-' . number_format($emp['total_deductions'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700"><?php echo e(number_format($emp['total_net_salary'], 0, ',', '.')); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($emp['total_thr'] > 0 ? number_format($emp['total_thr'], 0, ',', '.') : '—'); ?></td>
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
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($mr['regular_recorded'] > 0 ? number_format($mr['regular_recorded'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($mr['borongan_payable'] > 0 ? number_format($mr['borongan_payable'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right text-slate-700"><?php echo e($mr['thr_recorded'] > 0 ? number_format($mr['thr_recorded'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900"><?php echo e($mr['total_cost'] > 0 ? number_format($mr['total_cost'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-700"><?php echo e($mr['total_paid'] > 0 ? number_format($mr['total_paid'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-3 text-right font-semibold text-amber-700"><?php echo e($mr['unpaid_balance'] > 0 ? number_format($mr['unpaid_balance'], 0, ',', '.') : '—'); ?></td>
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
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'meal_allowance' && ($overviewData['has_years'] ?? false)): ?>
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

            <!-- Tabel Rekap Pengeluaran Uang Makan per Bulan -->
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

            <!-- Quick Month Picker Modal -->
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

            <!-- Slide-Over Detail Drawer -->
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

    <!-- TAB 6: KOMPARASI TAHUNAN (YoY & HISTORIS LINTAS TAHUN) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'comparison'): ?>
        <?php
            $comparisonList = $comparisonData['comparison'] ?? [];
            $maxYoyBar = max(1.0, (float) collect($comparisonList)->max(fn ($c) => max($c['financial']['total_omset'] ?? 0, $c['financial']['total_margin'] ?? 0, abs($c['financial']['total_nett'] ?? 0))));
        ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($comparisonList) > 0): ?>
            <div class="bg-white p-5 rounded-xl border border-slate-200/60 shadow-2xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Grafik Historis Lintas Tahun (YoY)</h3>
                        <p class="text-xs text-slate-500">Perbandingan Omzet, Gross Margin, dan Laba Bersih antar tahun operasional</p>
                    </div>
                    <div class="flex items-center gap-3 text-[10px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#142B4A] inline-block"></span> Omzet</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-600 inline-block"></span> Margin</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-teal-500 inline-block"></span> Laba Bersih</span>
                    </div>
                </div>
                <div class="h-44 flex items-end gap-6 pt-4 border-b border-slate-200 px-4">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $comparisonList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $cOmset = (float) ($c['financial']['total_omset'] ?? 0);
                            $cMargin = (float) ($c['financial']['total_margin'] ?? 0);
                            $cNett = max(0.0, (float) ($c['financial']['total_nett'] ?? 0));
                        ?>
                        <div class="flex flex-col items-center gap-1 h-full justify-end min-w-[72px]">
                            <div class="flex items-end justify-center gap-1.5 h-36">
                                <div class="w-4 rounded-t bg-[#142B4A]" style="height: <?php echo e($cOmset > 0 ? max(4, round(($cOmset / $maxYoyBar) * 100, 1)) : 0); ?>%"></div>
                                <div class="w-4 rounded-t bg-emerald-600" style="height: <?php echo e($cMargin > 0 ? max(4, round(($cMargin / $maxYoyBar) * 100, 1)) : 0); ?>%"></div>
                                <div class="w-4 rounded-t bg-teal-500" style="height: <?php echo e($cNett > 0 ? max(4, round(($cNett / $maxYoyBar) * 100, 1)) : 0); ?>%"></div>
                            </div>
                            <span class="text-xs font-bold font-mono text-slate-800"><?php echo e($c['year']); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <div class="bg-white rounded-xl border border-slate-200/60 shadow-2xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Perbandingan Kinerja Konsolidasi Lintas Tahun Operasional</h3>
                    <p class="text-xs text-slate-500">Mencakup performa keuangan konsolidasi, pertumbuhan YoY %, biaya operasional Analisa, beban Payroll, THR, dan produksi (aktif maupun diarsipkan)</p>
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
                            <th class="px-4 py-3.5 text-center">Karyawan</th>
                            <th class="px-4 py-3.5 text-right text-teal-700">THR (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3.5 text-right">YoY Laba</th>
                            <th class="px-4 py-3.5 text-right">Bank BRI+BNI</th>
                            <th class="px-4 py-3.5 text-right">Input RM (Kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $comparisonList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $cp = $c['payroll'] ?? [];
                                $yoyNett = $c['yoy']['nett_yoy_pct'] ?? null;
                            ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-4 font-sans font-black text-slate-900 text-sm"><?php echo e($c['year']); ?></td>
                                <td class="px-4 py-4 font-sans">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase <?php echo e($c['is_archived'] ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'); ?>">
                                        <?php echo e($c['is_archived'] ? 'Diarsipkan' : 'Aktif'); ?>

                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right text-slate-800"><?php echo e($c['financial']['total_omset'] > 0 ? number_format($c['financial']['total_omset'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-4 text-right font-bold text-emerald-700"><?php echo e($c['financial']['total_margin'] != 0 ? number_format($c['financial']['total_margin'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-4 text-right text-amber-700"><?php echo e($c['financial']['total_cost'] > 0 ? number_format($c['financial']['total_cost'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-4 text-right font-semibold text-emerald-700"><?php echo e(($cp['total_payroll_expense'] ?? 0) > 0 ? number_format($cp['total_payroll_expense'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-4 text-center text-slate-700"><?php echo e(($cp['employee_count'] ?? 0) > 0 ? $cp['employee_count'] : '—'); ?></td>
                                <td class="px-4 py-4 text-right text-teal-700"><?php echo e(($cp['thr_total'] ?? 0) > 0 ? number_format($cp['thr_total'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-4 text-right font-black <?php echo e($c['financial']['total_nett'] < 0 ? 'text-rose-700' : 'text-[#142B4A]'); ?>">
                                    <?php echo e($c['financial']['total_nett'] != 0 ? number_format($c['financial']['total_nett'], 0, ',', '.') : '—'); ?>

                                </td>
                                <td class="px-4 py-4 text-right">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($yoyNett === null): ?>
                                        <span class="text-slate-400">—</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo e($yoyNett >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'); ?>">
                                            <?php echo e($yoyNett >= 0 ? '+' : ''); ?><?php echo e(number_format($yoyNett, 1, ',', '.')); ?>%
                                        </span>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </td>
                                <td class="px-4 py-4 text-right text-slate-700"><?php echo e(($c['financial']['total_bank'] ?? 0) > 0 ? number_format($c['financial']['total_bank'], 0, ',', '.') : '—'); ?></td>
                                <td class="px-4 py-4 text-right text-slate-700"><?php echo e($c['operational']['total_rm_kg'] > 0 ? number_format($c['operational']['total_rm_kg'], 1, ',', '.') : '—'); ?></td>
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

<?php echo $__env->make('layouts.app', ['title' => 'Analitik Perusahaan — PT Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views\company\analytics.blade.php ENDPATH**/ ?>