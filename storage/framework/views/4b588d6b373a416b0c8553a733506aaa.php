<?php $__env->startSection('content'); ?>
<div class="flex-1 flex flex-col min-h-0 min-w-0 bg-slate-50"
     x-data="{
        filters: {
            search: <?php echo \Illuminate\Support\Js::from((string) request('search', ''))->toHtml() ?>,
            action: <?php echo \Illuminate\Support\Js::from((string) request('action', ''))->toHtml() ?>,
            user_id: <?php echo \Illuminate\Support\Js::from((string) request('user_id', ''))->toHtml() ?>,
            date: <?php echo \Illuminate\Support\Js::from((string) request('date', ''))->toHtml() ?>
        },
        stats: <?php echo \Illuminate\Support\Js::from($stats)->toHtml() ?>,
        selectedDateLabel: <?php echo \Illuminate\Support\Js::from($selectedDateLabel)->toHtml() ?>,
        isFiltering: false,
        filterDebounceTimer: null,
        fetchLogs(targetUrl = null) {
            const url = targetUrl
                ? new URL(targetUrl, window.location.origin)
                : new URL('<?php echo e(route('company.activity-logs.index')); ?>', window.location.origin);

            if (!targetUrl) {
                url.search = '';
                if (this.filters.search.trim() !== '') {
                    url.searchParams.set('search', this.filters.search.trim());
                }
                if (this.filters.action !== '') {
                    url.searchParams.set('action', this.filters.action);
                }
                if (this.filters.user_id !== '') {
                    url.searchParams.set('user_id', this.filters.user_id);
                }
                if (this.filters.date !== '') {
                    url.searchParams.set('date', this.filters.date);
                }
            } else {
                this.filters.search = url.searchParams.get('search') || '';
                this.filters.action = url.searchParams.get('action') || '';
                this.filters.user_id = url.searchParams.get('user_id') || '';
                this.filters.date = url.searchParams.get('date') || '';
            }

            this.isFiltering = true;
            fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(r => {
                if (!r.ok) throw new Error('Gagal memuat riwayat aktivitas');
                return r.json();
            })
            .then(data => {
                if (data.stats) {
                    this.stats = data.stats;
                }
                this.selectedDateLabel = data.selected_date_label || null;
                if (typeof data.table_html === 'string' && this.$refs.logsTableContainer) {
                    this.$refs.logsTableContainer.innerHTML = data.table_html;
                }
                window.history.replaceState({}, '', url.toString());
            })
            .catch(() => {})
            .finally(() => {
                this.isFiltering = false;
            });
        },
        scheduleSearchFetch() {
            clearTimeout(this.filterDebounceTimer);
            this.filterDebounceTimer = setTimeout(() => {
                this.fetchLogs();
            }, 300);
        },
        clearDateFilter() {
            this.filters.date = '';
            this.fetchLogs();
        },
        handlePaginationClick(event) {
            const link = event.target.closest('a[href]');
            if (!link || !link.getAttribute('href')) return;
            event.preventDefault();
            this.fetchLogs(link.getAttribute('href'));
        }
     }">

    <!-- HEADER SECTION -->
    <div class="bg-white border-b border-slate-200 px-4 sm:px-6 py-5 shrink-0 shadow-2xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <svg class="w-6 h-6 text-sky-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Log Aktivitas Perusahaan</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Rekam jejak audit keamanan komprehensif seluruh aktivitas login, perubahan data user, manipulasi tahun operasional, dan mutasi sistem.
            </p>
        </div>

        <!-- KPI SUMMARY STATS -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5 items-stretch">
            <div class="h-full min-h-[82px] p-4 bg-slate-50 border border-slate-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Aktivitas</p>
                <p class="text-2xl font-black text-slate-900 tabular-nums mt-1.5" x-text="stats.total_logs"><?php echo e($stats['total_logs']); ?></p>
            </div>
            <div class="h-full min-h-[82px] p-4 bg-sky-50/70 border border-sky-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-sky-700 uppercase tracking-wider">Aktivitas Hari Ini</p>
                <p class="text-2xl font-black text-sky-900 tabular-nums mt-1.5" x-text="stats.today_logs"><?php echo e($stats['today_logs']); ?></p>
            </div>
            <div class="h-full min-h-[82px] p-4 bg-indigo-50/70 border border-indigo-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider">Aksi Pengguna</p>
                <p class="text-2xl font-black text-indigo-900 tabular-nums mt-1.5" x-text="stats.user_actions"><?php echo e($stats['user_actions']); ?></p>
            </div>
            <div class="h-full min-h-[82px] p-4 bg-amber-50/70 border border-amber-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Aksi Tahun/Sistem</p>
                <p class="text-2xl font-black text-amber-900 tabular-nums mt-1.5" x-text="stats.system_actions"><?php echo e($stats['system_actions']); ?></p>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">

        <!-- AUTOMATIC FILTER & SEARCH BAR -->
        <form action="<?php echo e(route('company.activity-logs.index')); ?>" method="GET" @submit.prevent="fetchLogs()"
              class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-[200px]">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" name="search" x-model="filters.search" @input="scheduleSearchFetch()"
                           placeholder="Cari deskripsi, aktor, modul..."
                           class="w-full pl-9 pr-3.5 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                </div>
            </div>

            <div class="w-full sm:w-44">
                <select name="action" x-model="filters.action" @change="fetchLogs()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    <option value="">Semua Tindakan</option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $act): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($act); ?>"><?php echo e($act); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </select>
            </div>

            <div class="w-full sm:w-48">
                <select name="user_id" x-model="filters.user_id" @change="fetchLogs()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    <option value="">Semua Personil</option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $usr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($usr->id); ?>"><?php echo e($usr->name); ?> (<?php echo e(strtoupper($usr->role ?? 'user')); ?>)</option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </select>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <label for="activity_log_date_filter" class="text-xs font-semibold text-slate-600 whitespace-nowrap">Tanggal:</label>
                <div class="relative flex items-center flex-1 sm:flex-none">
                    <input id="activity_log_date_filter" type="date" name="date" x-model="filters.date" @change="fetchLogs()"
                           aria-label="Filter tanggal aktivitas"
                           class="w-full sm:w-auto px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    <button type="button" x-show="filters.date !== ''" x-cloak @click="clearDateFilter()"
                            title="Tampilkan seluruh tanggal"
                            aria-label="Tampilkan seluruh tanggal"
                            class="ml-1.5 px-2 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors whitespace-nowrap">
                        Semua
                    </button>
                </div>
            </div>

            <span x-show="selectedDateLabel" x-cloak class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700" x-text="selectedDateLabel"></span>

            <div x-show="isFiltering" x-cloak class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200">
                <span class="w-3.5 h-3.5 border-2 border-sky-600 border-t-transparent rounded-full animate-spin"></span>
                <span>Memuat...</span>
            </div>
        </form>

        <!-- LOGS TABLE -->
        <div class="relative bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div x-show="isFiltering" x-cloak class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 flex items-center justify-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-sm text-xs font-bold text-[#142B4A]">
                    <span class="w-4 h-4 border-2 border-[#142B4A] border-t-transparent rounded-full animate-spin"></span>
                    <span>Memperbarui riwayat aktivitas...</span>
                </div>
            </div>

            <div x-ref="logsTableContainer" @click="handlePaginationClick($event)">
                <?php echo $__env->make('company.activity_logs.partials.table', ['logs' => $logs], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', ['title' => 'Log Aktivitas Perusahaan — PT Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/company/activity_logs/index.blade.php ENDPATH**/ ?>