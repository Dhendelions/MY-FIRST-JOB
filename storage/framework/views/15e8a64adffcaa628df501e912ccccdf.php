<?php $__env->startSection('content'); ?>
<div class="flex-1 flex flex-col min-h-0 min-w-0 bg-slate-50"
     x-data="{
        activeUserModal: null,
        selectedUser: null,
        filters: {
            search: <?php echo \Illuminate\Support\Js::from((string) request('search', ''))->toHtml() ?>,
            role: <?php echo \Illuminate\Support\Js::from((string) request('role', ''))->toHtml() ?>,
            status: <?php echo \Illuminate\Support\Js::from((string) request('status', ''))->toHtml() ?>
        },
        stats: <?php echo \Illuminate\Support\Js::from($stats)->toHtml() ?>,
        isFiltering: false,
        filterDebounceTimer: null,
        fetchUsers(targetUrl = null) {
            const url = targetUrl
                ? new URL(targetUrl, window.location.origin)
                : new URL('<?php echo e(route('company.users.index')); ?>', window.location.origin);

            if (!targetUrl) {
                url.search = '';
                if (this.filters.search.trim() !== '') {
                    url.searchParams.set('search', this.filters.search.trim());
                }
                if (this.filters.role !== '') {
                    url.searchParams.set('role', this.filters.role);
                }
                if (this.filters.status !== '') {
                    url.searchParams.set('status', this.filters.status);
                }
            } else {
                this.filters.search = url.searchParams.get('search') || '';
                this.filters.role = url.searchParams.get('role') || '';
                this.filters.status = url.searchParams.get('status') || '';
            }

            this.isFiltering = true;
            fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(r => {
                if (!r.ok) throw new Error('Gagal memuat data pengguna');
                return r.json();
            })
            .then(data => {
                if (data.stats) {
                    this.stats = data.stats;
                }
                if (typeof data.table_html === 'string' && this.$refs.usersTableContainer) {
                    this.$refs.usersTableContainer.innerHTML = data.table_html;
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
                this.fetchUsers();
            }, 300);
        },
        handlePaginationClick(event) {
            const link = event.target.closest('a[href]');
            if (!link || !link.getAttribute('href')) return;
            event.preventDefault();
            this.fetchUsers(link.getAttribute('href'));
        },
        userForm: {
            id: null,
            name: '',
            email: '',
            role: 'admin',
            whatsapp: '',
            password: '',
            password_confirmation: ''
        },
        openAddUser() {
            this.userForm = { id: null, name: '', email: '', role: 'admin', whatsapp: '', password: '', password_confirmation: '' };
            this.activeUserModal = 'modal-add-user';
        },
        openEditUser(user) {
            this.selectedUser = user;
            this.userForm = { id: user.id, name: user.name, email: user.email, whatsapp: user.whatsapp || '' };
            this.activeUserModal = 'modal-edit-user';
        },
        openChangeRole(user) {
            this.selectedUser = user;
            this.userForm.role = user.role;
            this.activeUserModal = 'modal-change-role';
        },
        openResetPassword(user) {
            this.selectedUser = user;
            this.userForm.password = '';
            this.userForm.password_confirmation = '';
            this.activeUserModal = 'modal-reset-password';
        }
     }">

    <!-- HEADER SECTION -->
    <div class="bg-white border-b border-slate-200 px-4 sm:px-6 py-5 shrink-0 shadow-2xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                <svg class="w-6 h-6 text-sky-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span>Manajemen Pengguna</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Kelola akun seluruh personil, hak akses Owner dan Admin, status keaktifan, dan kredensial keamanan.
            </p>
        </div>

        <!-- KPI SUMMARY STATS -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mt-5 items-stretch">
            <div class="h-full min-h-[84px] p-4 bg-slate-50 border border-slate-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Akun</p>
                <p class="text-2xl font-black text-slate-900 tabular-nums mt-1.5" x-text="stats.total"><?php echo e($stats['total']); ?></p>
            </div>
            <div class="h-full min-h-[84px] p-4 bg-amber-50/70 border border-amber-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Owner</p>
                <p class="text-2xl font-black text-amber-900 tabular-nums mt-1.5" x-text="stats.owners"><?php echo e($stats['owners']); ?></p>
            </div>
            <div class="h-full min-h-[84px] p-4 bg-sky-50/70 border border-sky-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-sky-700 uppercase tracking-wider">Admin</p>
                <p class="text-2xl font-black text-sky-900 tabular-nums mt-1.5" x-text="stats.admins"><?php echo e($stats['admins']); ?></p>
            </div>
            <div class="h-full min-h-[84px] p-4 bg-emerald-50/70 border border-emerald-200/80 rounded-xl flex flex-col justify-between">
                <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Aktif</p>
                <p class="text-2xl font-black text-emerald-900 tabular-nums mt-1.5" x-text="stats.active"><?php echo e($stats['active']); ?></p>
            </div>
            <div class="h-full min-h-[84px] p-4 bg-rose-50/70 border border-rose-200/80 rounded-xl flex flex-col justify-between col-span-2 sm:col-span-1">
                <p class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Nonaktif</p>
                <p class="text-2xl font-black text-rose-900 tabular-nums mt-1.5" x-text="stats.inactive"><?php echo e($stats['inactive']); ?></p>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">

        <!-- AUTOMATIC FILTER & SEARCH BAR -->
        <form action="<?php echo e(route('company.users.index')); ?>" method="GET" @submit.prevent="fetchUsers()"
              class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-[220px]">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" name="search" x-model="filters.search" @input="scheduleSearchFetch()"
                           placeholder="Cari nama, email, whatsapp..."
                           class="w-full pl-9 pr-3.5 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                </div>
            </div>

            <div class="w-full sm:w-40">
                <select name="role" x-model="filters.role" @change="fetchUsers()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    <option value="">Semua Peran</option>
                    <option value="owner">Owner</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div class="w-full sm:w-40">
                <select name="status" x-model="filters.status" @change="fetchUsers()"
                        class="w-full px-3 py-2 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <div x-show="isFiltering" x-cloak class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200">
                <span class="w-3.5 h-3.5 border-2 border-sky-600 border-t-transparent rounded-full animate-spin"></span>
                <span>Memuat...</span>
            </div>
        </form>

        <!-- USERS TABLE -->
        <div class="relative bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div x-show="isFiltering" x-cloak class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 flex items-center justify-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-sm text-xs font-bold text-[#142B4A]">
                    <span class="w-4 h-4 border-2 border-[#142B4A] border-t-transparent rounded-full animate-spin"></span>
                    <span>Memperbarui daftar pengguna...</span>
                </div>
            </div>

            <div x-ref="usersTableContainer" @click="handlePaginationClick($event)">
                <?php echo $__env->make('company.users.partials.table', ['users' => $users], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>
    </div>

    <!-- MODAL 1: TAMBAH PENGGUNA -->
    <div x-show="activeUserModal === 'modal-add-user'" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs transition-opacity" @click="activeUserModal = null"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-100 my-8">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">+ Tambah Pengguna Baru</h3>
                    <button @click="activeUserModal = null" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form action="<?php echo e(route('company.users.store')); ?>" method="POST" class="mt-4 space-y-3.5">
                    <?php echo csrf_field(); ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="userForm.name" required class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="userForm.email" required class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Peran Akses <span class="text-rose-500">*</span></label>
                        <select name="role" x-model="userForm.role" class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                            <option value="admin">Admin (Akses Analisa & Cost)</option>
                            <option value="owner">Owner (Akses Penuh Seluruh Modul & Keuangan)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp (Opsional)</label>
                        <input type="text" name="whatsapp" x-model="userForm.whatsapp" placeholder="08..." class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Sementara <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter..." class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="activeUserModal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold bg-sky-600 hover:bg-sky-500 text-white rounded-xl shadow-md shadow-sky-600/20">Buat Pengguna</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: EDIT PENGGUNA -->
    <div x-show="activeUserModal === 'modal-edit-user'" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs transition-opacity" @click="activeUserModal = null"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-100 my-8">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Edit Informasi Pengguna</h3>
                    <button @click="activeUserModal = null" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form :action="'/company/users/' + (selectedUser ? selectedUser.id : '')" method="POST" class="mt-4 space-y-3.5">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="userForm.name" required class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="userForm.email" required class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp</label>
                        <input type="text" name="whatsapp" x-model="userForm.whatsapp" class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:outline-none">
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="activeUserModal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold bg-sky-600 hover:bg-sky-500 text-white rounded-xl shadow-md">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: UBAH PERAN -->
    <div x-show="activeUserModal === 'modal-change-role'" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs transition-opacity" @click="activeUserModal = null"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-100 my-8">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Ubah Peran Akses</h3>
                    <button @click="activeUserModal = null" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form :action="'/company/users/' + (selectedUser ? selectedUser.id : '') + '/role'" method="POST" class="mt-4 space-y-4">
                    <?php echo csrf_field(); ?>
                    <div>
                        <p class="text-xs text-slate-600">Ubah peran untuk: <strong class="text-slate-900" x-text="selectedUser ? selectedUser.name : ''"></strong></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Peran Baru <span class="text-rose-500">*</span></label>
                        <select name="role" x-model="userForm.role" class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white">
                            <option value="admin">Admin (Akses Analisa & Cost)</option>
                            <option value="owner">Owner (Akses Penuh Seluruh Modul & Keuangan)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Perhatian: Perusahaan wajib memiliki minimal satu akun Owner yang aktif.</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="activeUserModal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold bg-amber-600 hover:bg-amber-500 text-white rounded-xl shadow-md">Perbarui Peran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 4: RESET PASSWORD -->
    <div x-show="activeUserModal === 'modal-reset-password'" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs transition-opacity" @click="activeUserModal = null"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-100 my-8">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-bold text-slate-900">Reset Password Pengguna</h3>
                    <button @click="activeUserModal = null" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form :action="'/company/users/' + (selectedUser ? selectedUser.id : '') + '/reset-password'" method="POST" class="mt-4 space-y-3.5">
                    <?php echo csrf_field(); ?>
                    <div>
                        <p class="text-xs text-slate-600">Reset password untuk: <strong class="text-slate-900" x-text="selectedUser ? selectedUser.name : ''"></strong></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter..." class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password Baru <span class="text-rose-500">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi password baru..." class="w-full text-xs sm:text-sm px-3.5 py-2.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:outline-none">
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="activeUserModal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold bg-purple-600 hover:bg-purple-500 text-white rounded-xl shadow-md">Simpan Password Baru</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('layouts.app', ['title' => 'Manajemen Pengguna — PT Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views\company\users\index.blade.php ENDPATH**/ ?>