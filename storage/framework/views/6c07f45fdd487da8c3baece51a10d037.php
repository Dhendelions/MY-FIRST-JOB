<?php $__env->startSection('content'); ?>
<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto w-full">

    <!-- 1. WELCOME BANNER (Streamlined, Clean Executive Card) -->
    <div class="relative overflow-hidden rounded-2xl bg-white p-6 sm:p-7 text-[#263445] shadow-xs border border-[#E5EAF0] reveal-on-scroll card-clean">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-[#142B4A] via-[#526780] to-sky-400"></div>

        <div class="relative z-10 space-y-2">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#263445]">
                Halo, <?php echo e($user->name); ?>! 👋
            </h1>
            <p class="text-xs sm:text-sm text-[#7B8794] max-w-2xl leading-relaxed">
                Selamat datang di dasbor kolaborasi <span class="text-[#142B4A] font-bold">Dadhen Mandiri</span>. Kelola lembar spreadsheet dokumen, formula, anggaran, dan perencanaan proyek bersama seluruh anggota tim Anda.
            </p>
        </div>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isOwner() && $user->isActive() && $ownerKpis !== null): ?>
    <!-- 2. EXECUTIVE KPI CARDS (OWNER ONLY — REAL-TIME DATABASE INTEGRATION) -->
    <div class="space-y-3"
         x-data="{
            kpis: <?php echo \Illuminate\Support\Js::from($ownerKpis)->toHtml() ?>,
            loadingKpis: false,
            kpiError: '',
            async refreshKpis() {
                this.loadingKpis = true;
                this.kpiError = '';
                try {
                    const res = await fetch('<?php echo e(route('dashboard.owner-kpis')); ?>', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) {
                        throw new Error('Gagal memuat ringkasan KPI terbaru.');
                    }
                    const json = await res.json();
                    if (json && json.data) {
                        this.kpis = json.data;
                    }
                } catch (e) {
                    this.kpiError = e.message || 'Terjadi kesalahan saat memperbarui data KPI.';
                } finally {
                    this.loadingKpis = false;
                }
            }
         }">
        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
            <div class="flex items-center gap-2 text-xs text-[#7B8794]">
                <span class="font-bold text-[#142B4A] uppercase tracking-wider">Ringkasan Eksekutif</span>
                <span>&bull;</span>
                <span class="font-mono font-semibold text-[#526780]" x-text="kpis.period_label"></span>
            </div>
            <button type="button"
                    @click="refreshKpis()"
                    :disabled="loadingKpis"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold text-[#526780] hover:text-[#142B4A] hover:bg-slate-100 border border-transparent hover:border-[#E5EAF0] transition-colors disabled:opacity-50">
                <svg class="w-3.5 h-3.5" :class="loadingKpis ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span x-text="loadingKpis ? 'Memuat data...' : 'Perbarui KPI'">Perbarui KPI</span>
            </button>
        </div>

        <div x-show="kpiError" x-cloak class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-700" x-text="kpiError"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" :class="loadingKpis ? 'opacity-70 transition-opacity' : ''">

            <!-- KPI 1: Omzet Tahun Ini (Analisa) -->
            <div class="dashboard-kpi-card group relative bg-white rounded-2xl p-5 border border-[#E5EAF0] shadow-xs hover:border-sky-300 hover:shadow-card-hover transition-all duration-200 ease-out hover:-translate-y-0.5 reveal-on-scroll overflow-hidden">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-[#7B8794] uppercase tracking-wider">Omzet Tahun Ini</span>
                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-700 border border-sky-200/80 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 min-w-0">
                    <span class="block text-xl sm:text-2xl font-extrabold text-[#263445] font-mono leading-tight break-words"
                          x-text="kpis.omzet.formatted">
                        <?php echo e($ownerKpis['omzet']['formatted']); ?>

                    </span>
                </div>
                <p class="text-[11px] font-medium text-[#526780] mt-2 truncate" x-text="kpis.omzet.status_text"></p>
                <p class="text-[10px] text-[#7B8794] mt-0.5 truncate" x-text="'Sumber: ' + kpis.omzet.source"></p>
            </div>

            <!-- KPI 2: Total Pengeluaran Tahun Ini (Analisa RM + Cost + Payroll tanpa duplikasi) -->
            <div class="dashboard-kpi-card group relative bg-white rounded-2xl p-5 border border-[#E5EAF0] shadow-xs hover:border-amber-300 hover:shadow-card-hover transition-all duration-200 ease-out hover:-translate-y-0.5 reveal-on-scroll overflow-hidden">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-[#7B8794] uppercase tracking-wider">Total Pengeluaran Tahun Ini</span>
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-200/80 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 min-w-0">
                    <span class="block text-xl sm:text-2xl font-extrabold text-[#263445] font-mono leading-tight break-words"
                          x-text="kpis.pengeluaran.formatted">
                        <?php echo e($ownerKpis['pengeluaran']['formatted']); ?>

                    </span>
                </div>
                <p class="text-[11px] font-medium text-[#526780] mt-2 truncate" x-text="kpis.pengeluaran.status_text" :title="kpis.pengeluaran.status_text"></p>
                <p class="text-[10px] text-[#7B8794] mt-0.5 truncate" x-text="'Sumber: ' + kpis.pengeluaran.source"></p>
            </div>

            <!-- KPI 3: Laba Tahun Ini (Rumus Analisa: Gross Margin - Cost - Payroll) -->
            <div class="dashboard-kpi-card group relative bg-white rounded-2xl p-5 border border-[#E5EAF0] shadow-xs hover:border-emerald-300 hover:shadow-card-hover transition-all duration-200 ease-out hover:-translate-y-0.5 reveal-on-scroll overflow-hidden">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-[#7B8794] uppercase tracking-wider">Laba Tahun Ini</span>
                    <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0"
                         :class="kpis.laba.is_negative ? 'bg-rose-50 text-rose-700 border-rose-200/80' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 min-w-0">
                    <span class="block text-xl sm:text-2xl font-extrabold font-mono leading-tight break-words"
                          :class="!kpis.laba.has_data ? 'text-[#7B8794]' : (kpis.laba.is_negative ? 'text-rose-700' : 'text-emerald-700')"
                          x-text="kpis.laba.formatted">
                        <?php echo e($ownerKpis['laba']['formatted']); ?>

                    </span>
                </div>
                <p class="text-[11px] font-medium text-[#526780] mt-2 truncate" x-text="kpis.laba.status_text"></p>
                <p class="text-[10px] text-[#7B8794] mt-0.5 truncate" x-text="'Sumber: ' + kpis.laba.source"></p>
            </div>

            <!-- KPI 4: Rekan Tim Aktif (Users table: non-Owner active accounts) -->
            <div class="dashboard-kpi-card group relative bg-white rounded-2xl p-5 border border-[#E5EAF0] shadow-xs hover:border-indigo-300 hover:shadow-card-hover transition-all duration-200 ease-out hover:-translate-y-0.5 reveal-on-scroll overflow-hidden">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-[#7B8794] uppercase tracking-wider">Rekan Tim Aktif</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200/80 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 min-w-0">
                    <span class="block text-xl sm:text-2xl font-extrabold text-[#263445] font-mono leading-tight"
                          x-text="kpis.rekan_tim.formatted">
                        <?php echo e($ownerKpis['rekan_tim']['formatted']); ?>

                    </span>
                </div>
                <p class="text-[11px] font-medium text-[#526780] mt-2 truncate" x-text="kpis.rekan_tim.status_text"></p>
                <p class="text-[10px] text-[#7B8794] mt-0.5 truncate" x-text="'Sumber: ' + kpis.rekan_tim.source"></p>
            </div>

        </div>
    </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- 3. WORKSPACE PERUSAHAAN TERPUSAT (HIERARKI TAHUN & BULAN) -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if((isset($operationalYears) && $operationalYears->isNotEmpty()) || $user->isOwner()): ?>
    <div class="workspace-overview-panel bg-white rounded-2xl border border-[#E5EAF0] shadow-xs p-6 space-y-6 reveal-on-scroll">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E5EAF0]">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded-full bg-[#F5F7FA] text-[#142B4A] border border-[#E5EAF0] font-bold text-[11px] inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#142B4A] animate-pulse"></span>
                    Sistem Terpusat
                </span>
                <h2 class="text-lg font-bold text-[#263445] tracking-tight">Ruang Kerja Perusahaan Dadhen Mandiri</h2>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <span class="text-xs font-mono text-[#7B8794]">Total: <strong class="text-[#263445]"><?php echo e($operationalYears->count()); ?> Tahun</strong></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isOwner()): ?>
                    <button type="button"
                            @click="$dispatch('open-initiate-workspace')"
                            class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl btn-primary-gradient font-bold text-xs leading-none whitespace-nowrap shrink-0 shadow-xs">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Tahun</span>
                    </button>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($operationalYears->isNotEmpty()): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5"
             x-data="{
                openUnlockModal(year) {
                    $dispatch('open-workspace-unlock', {
                        year: year,
                        title: 'Ruang Kerja ' + year,
                        actionUrl: '/company/year/' + year + '/unlock'
                    });
                },
                openPasswordModal(year) {
                    $dispatch('open-workspace-password-settings', {
                        year: year,
                        actionUrl: '/company/year/' + year + '/password'
                    });
                }
             }">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $operationalYears; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opY): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $isUnlocked = $opY->isUnlockedForUser(Auth::id());
                    $isAdminArchived = $opY->is_archived && Auth::user()->isAdmin();
                ?>
                <div class="company-workspace-card group relative rounded-2xl p-5 sm:p-6 transition-all duration-220 flex flex-col justify-between overflow-hidden select-none <?php echo e($isAdminArchived ? 'card-archived-disabled cursor-not-allowed' : 'card-clean hover:-translate-y-1 cursor-pointer'); ?>"
                     <?php if($isAdminArchived): ?>
                         @click.prevent.stop
                     <?php else: ?>
                         @click="<?php if(Auth::user()->isOwner() || $isUnlocked): ?> window.location.href = '<?php echo e(route('company.year', $opY->year)); ?>' <?php elseif(Auth::user()->isAdmin() && !$opY->hasPassword()): ?> $dispatch('open-workspace-no-password', { year: <?php echo e($opY->year); ?>, title: 'Ruang Kerja <?php echo e($opY->year); ?>' }) <?php else: ?> openUnlockModal(<?php echo e($opY->year); ?>) <?php endif; ?>"
                     <?php endif; ?>>
                    
                    <div class="relative z-10 space-y-4">
                        <!-- Card Header: Workspace Icon, Workspace Name, Member Count & Status -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 rounded-xl <?php echo e($isAdminArchived ? 'bg-slate-200 text-slate-500 border border-slate-300' : 'bg-gradient-to-br from-[#315E91] to-[#1E3E66] text-white shadow-xs group-hover:scale-105'); ?> flex items-center justify-center font-extrabold text-base transition-all duration-200 shrink-0">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isAdminArchived): ?>
                                        <span class="text-xl">🔒</span>
                                    <?php else: ?>
                                        <?php echo e($opY->year); ?>

                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-extrabold text-[#263445] text-base <?php echo e($isAdminArchived ? 'text-slate-500' : 'group-hover:text-[#315E91]'); ?> transition-colors tracking-tight truncate" aria-label="Workspace <?php echo e($opY->year); ?>">
                                        Ruang Kerja <?php echo e($opY->year); ?>

                                    </h3>
                                    <p class="text-xs text-[#7B8794] mt-0.5 font-medium flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#526780]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                        <span><?php echo e($totalMembers); ?> Anggota</span>
                                        <span>&bull;</span>
                                        <span>12 Bulan Operasional</span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($opY->is_archived): ?>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider <?php echo e($isAdminArchived ? 'bg-slate-200 text-slate-600 border border-slate-300' : 'bg-[#FEF3C7] text-[#b45309] border border-amber-200'); ?>">
                                        🔒 Diarsipkan
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#DCFCE7] text-[#15803d] border border-emerald-200">
                                        Aktif
                                    </span>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Action Footer -->
                    <div class="relative z-10 pt-4 mt-5 border-t border-[#E5EAF0] flex items-center justify-between gap-2" @click.stop>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Auth::user()->isOwner()): ?>
                            <div class="flex items-center gap-1.5">
                                <button type="button" 
                                        @click="openPasswordModal(<?php echo e($opY->year); ?>)"
                                        class="px-2.5 py-1.5 rounded-lg btn-secondary-gradient text-xs font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-[#7B8794]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                    <span>Password</span>
                                </button>

                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($opY->is_archived): ?>
                                    <form action="<?php echo e(route('company.years.restore', $opY->id)); ?>" method="POST" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-xs border border-emerald-200 transition-all duration-180 hover:-translate-y-0.5 active:translate-y-0">
                                            Pulihkan
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button"
                                            @click="$dispatch('open-global-confirm', { action: '<?php echo e(route('company.years.archive', $opY->id)); ?>', title: 'Arsipkan Tahun <?php echo e($opY->year); ?>?', message: 'Semua workspace pada tahun ini akan menjadi hanya-baca. Admin tidak lagi dapat membukanya.', submitLabel: 'Arsipkan' })"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 font-semibold text-xs border border-amber-200 transition-all duration-180 hover:-translate-y-0.5 active:translate-y-0">
                                        Arsipkan
                                    </button>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>

                            <a href="<?php echo e(route('company.year', $opY->year)); ?>" 
                               class="px-3.5 py-1.5 rounded-xl btn-primary-gradient font-bold text-xs flex items-center gap-1" aria-label="Buka Workspace">
                                <span>Buka Ruang Kerja</span>
                                <svg class="w-3.5 h-3.5 text-white/90 group-hover:translate-x-0.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        <?php elseif($isAdminArchived): ?>
                            <div class="w-full py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 font-semibold text-xs flex items-center justify-center gap-1.5 cursor-not-allowed">
                                <span>🔒</span>
                                <span>Ruang Kerja Diarsipkan</span>
                            </div>
                        <?php else: ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isUnlocked): ?>
                                <a href="<?php echo e(route('company.year', $opY->year)); ?>" 
                                   class="w-full py-2.5 rounded-xl btn-primary-gradient font-bold text-xs text-center flex items-center justify-center gap-2" aria-label="Buka Workspace">
                                    <span>Buka Ruang Kerja <?php echo e($opY->year); ?></span>
                                    <svg class="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            <?php elseif(!$opY->hasPassword()): ?>
                                <button type="button"
                                        @click="$dispatch('open-workspace-no-password', { year: <?php echo e($opY->year); ?>, title: 'Ruang Kerja <?php echo e($opY->year); ?>' })"
                                        class="w-full py-2.5 rounded-xl btn-secondary-gradient font-bold text-xs text-center flex items-center justify-center gap-2" aria-label="Password workspace belum diatur">
                                    <span>Konfigurasi Password Diperlukan</span>
                                </button>
                            <?php else: ?>
                                <button type="button" 
                                        @click="openUnlockModal(<?php echo e($opY->year); ?>)"
                                        class="w-full py-2.5 rounded-xl btn-secondary-gradient font-bold text-xs text-center flex items-center justify-center gap-2" aria-label="Buka Workspace">
                                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    <span>Buka Ruang Kerja <?php echo e($opY->year); ?></span>
                                    <svg class="w-3.5 h-3.5 text-[#7B8794] group-hover:translate-x-1 transition-all duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <?php else: ?>
        <div class="rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-6 text-center text-xs text-[#7B8794]">
            Belum ada tahun operasional tersedia. Klik <strong>Tambah Tahun</strong> untuk membuat ruang kerja tahun baru.
        </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['title' => 'Dasbor Ringkasan Operasional — Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/dashboard.blade.php ENDPATH**/ ?>