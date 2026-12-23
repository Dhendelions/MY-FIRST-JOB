<?php $__env->startSection('content'); ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500">
        <a href="<?php echo e(route('dashboard')); ?>" class="font-medium hover:text-[#315E91]">Dasbor</a>
        <span>/</span>
        <a href="<?php echo e(route('company.year', $operationalYear->year)); ?>" class="font-medium hover:text-[#315E91]">Ruang Kerja <?php echo e($operationalYear->year); ?></a>
        <span>/</span>
        <span class="font-bold text-slate-800"><?php echo e($monthlyWorkspace->name); ?></span>
    </nav>

    <!-- Header Card -->
    <div class="relative overflow-hidden rounded-2xl bg-white p-6 sm:p-7 text-[#263445] shadow-xs border border-[#E5EAF0] card-clean">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-[#F5F7FA] border border-[#E5EAF0] flex items-center justify-center font-black text-xl text-[#142B4A] font-mono shrink-0">
                    <?php echo e(sprintf('%02d', $monthlyWorkspace->month)); ?>

                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#F5F7FA] border border-[#E5EAF0] text-[11px] font-bold text-[#142B4A]">
                            <?php echo e($monthlyWorkspace->name); ?> <?php echo e($operationalYear->year); ?>

                        </span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($operationalYear->is_archived): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#FEF3C7] border border-amber-200 text-[11px] font-bold text-[#b45309]">
                                Diarsipkan (Hanya Baca)
                            </span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#DCFCE7] border border-emerald-200 text-[11px] font-bold text-[#15803d]">
                                Periode Aktif
                            </span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-[#263445] mt-1">
                        Pilih Kategori Spreadsheet — <?php echo e($monthlyWorkspace->name); ?> <?php echo e($operationalYear->year); ?>

                    </h1>
                    <p class="text-xs sm:text-sm text-[#7B8794] mt-0.5">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isOwner()): ?>
                            Silakan pilih ruang kerja pembukuan Analisa, Payroll, atau Uang Makan untuk bulan operasional ini.
                        <?php else: ?>
                            Silakan buka ruang kerja pembukuan Analisa untuk bulan operasional ini.
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <a href="<?php echo e(route('company.year', $operationalYear->year)); ?>"
                   class="px-4 py-2 rounded-xl btn-secondary-gradient text-xs font-bold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#526780]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali ke Tahun <?php echo e($operationalYear->year); ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Category Cards -->
    <div class="grid grid-cols-1 <?php echo e($user->isOwner() ? 'lg:grid-cols-3' : 'lg:grid-cols-2'); ?> gap-6">
        <!-- CARD 1: ANALISA (Blue Identity) -->
        <div class="group rounded-2xl bg-white border border-[#E5EAF0] hover:border-[#315E91]/40 shadow-xs hover:shadow-card-hover transition-all duration-200 flex flex-col justify-between p-6 sm:p-7">
            <div class="space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-sky-50 border border-sky-200 text-[#142B4A] flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-[#315E91]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#315E91]">Kategori Pembukuan</span>
                            <h2 class="text-xl font-extrabold text-[#263445]">Analisa</h2>
                        </div>
                    </div>

                    <span class="px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-xs font-bold text-[#142B4A] font-mono shrink-0">
                        <?php echo e($analisaSheets->count()); ?> Lembar Kerja
                    </span>
                </div>

                <p class="text-sm text-[#526780] leading-relaxed">
                    Manajemen operasional dan pembukuan produksi.
                </p>

                <!-- Worksheet Indicators -->
                <div class="space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7B8794]">Daftar Lembar Kerja</p>
                    <div class="flex flex-wrap gap-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $analisaSheets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sheet): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('company.workspace', [$operationalYear->year, $monthlyWorkspace->month, $sheet->name])); ?>"
                               class="px-3 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 border border-sky-200/80 text-xs font-semibold text-[#142B4A] transition-colors">
                                <?php echo e($sheet->name); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$user->isOwner()): ?>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-[11px] font-medium text-slate-500">
                                +3 Lembar Khusus Owner
                            </span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-6 border-t border-[#E5EAF0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="text-xs text-[#7B8794]">
                    <span class="font-semibold text-[#526780]">Aktivitas Terakhir:</span>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($lastAnalisaActivity): ?>
                        <span><?php echo e($lastAnalisaActivity->committed_at?->diffForHumans() ?? '-'); ?> (<?php echo e($lastAnalisaActivity->user?->name ?? 'Pengguna'); ?>)</span>
                    <?php else: ?>
                        <span>Belum ada aktivitas tercatat</span>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <a href="<?php echo e(route('company.workspace', [$operationalYear->year, $monthlyWorkspace->month])); ?>"
                   class="px-5 py-2.5 rounded-xl bg-[#142B4A] hover:bg-[#1E3E66] text-white text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-xs shrink-0">
                    <span>Buka Analisa</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isOwner()): ?>
        <!-- CARD 2: PAYROLL (Subtle Green Identity - Strictly Owner Only) -->
        <div class="group rounded-2xl bg-white border border-[#E5EAF0] hover:border-emerald-400/60 hover:shadow-card-hover shadow-xs transition-all duration-200 flex flex-col justify-between p-6 sm:p-7">
            <div class="space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Kategori Penggajian</span>
                            <h2 class="text-xl font-extrabold text-[#263445]">Payroll</h2>
                        </div>
                    </div>

                    <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800 font-mono shrink-0">
                        4 Lembar Kerja
                    </span>
                </div>

                <p class="text-sm text-[#526780] leading-relaxed">
                    Manajemen absensi, borongan, dan penggajian karyawan.
                </p>

                <!-- Four Worksheet Indicators -->
                <div class="space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7B8794]">Daftar Lembar Kerja</p>
                    <div class="flex flex-wrap gap-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['absensi' => 'Absensi', 'borongan' => 'Borongan', 'payroll' => 'Payroll', 'thr' => 'THR']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tabKey => $tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e(route('payroll.workspace', [$operationalYear->year, $monthlyWorkspace->month, $tabKey])); ?>"
                               class="px-3 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 text-xs font-semibold text-emerald-800 transition-colors">
                                <?php echo e($tabLabel); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-6 border-t border-[#E5EAF0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="text-xs text-[#7B8794]">
                    <span class="font-semibold text-[#526780]">Aktivitas Terakhir:</span>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($lastPayrollActivity): ?>
                        <span><?php echo e($lastPayrollActivity->created_at?->diffForHumans() ?? '-'); ?> (<?php echo e($lastPayrollActivity->user_name); ?>)</span>
                    <?php else: ?>
                        <span>Belum ada aktivitas tercatat</span>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <a href="<?php echo e(route('payroll.workspace', [$operationalYear->year, $monthlyWorkspace->month, 'absensi'])); ?>"
                   class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-xs shrink-0">
                    <span>Buka Payroll</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <!-- CARD 3: UANG MAKAN -->
        <div class="group rounded-2xl bg-white border border-[#E5EAF0] hover:border-amber-400/60 hover:shadow-card-hover shadow-xs transition-all duration-200 flex flex-col justify-between p-6 sm:p-7">
            <div class="space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Kategori Pengeluaran</span>
                            <h2 class="text-xl font-extrabold text-[#263445]">Uang Makan</h2>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-xs font-bold text-amber-800 font-mono shrink-0">
                        10 Baris
                    </span>
                </div>
                <p class="text-sm text-[#526780] leading-relaxed">
                    Pencatatan pembelian kebutuhan makan dalam tabel spreadsheet bulanan.
                </p>
                <div class="flex flex-wrap gap-2">
                    <span class="px-3 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-xs font-semibold text-amber-800">10 input</span>
                    <span class="px-3 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-600">1 baris TOTAL</span>
                </div>
            </div>
            <div class="pt-5 mt-6 border-t border-[#E5EAF0] flex items-center justify-end">
                <a href="<?php echo e(route('meal-allowance.workspace', [$operationalYear->year, $monthlyWorkspace->month])); ?>"
                   class="px-5 py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-xs shrink-0">
                    <span>Buka Uang Makan</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['title' => $monthlyWorkspace->name . ' ' . $operationalYear->year . ' — Pilihan Lembar Kerja Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/company/month.blade.php ENDPATH**/ ?>