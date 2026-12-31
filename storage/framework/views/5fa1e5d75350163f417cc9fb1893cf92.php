<?php
    $resolvedInitialMode = old('_auth_mode') ?: ($initialMode ?? 'login');
    $resolvedInitialMode = $resolvedInitialMode === 'register' ? 'register' : 'login';
    $loginHasErrors = $errors->any() && old('_auth_mode', $resolvedInitialMode) !== 'register';
    $registerHasErrors = $errors->any() && old('_auth_mode') === 'register';
?>

<?php $__env->startSection('content'); ?>
<style>
    .auth-sliding-overlay {
        transition: transform 0.6s cubic-bezier(0.65, 0, 0.35, 1);
        will-change: transform;
    }
    .auth-sliding-overlay.is-login {
        transform: translateX(0%);
    }
    .auth-sliding-overlay.is-register {
        transform: translateX(100%);
    }

    @media (min-width: 1024px) {
        .auth-slot-panel {
            transition: opacity 0.45s ease-in-out, transform 0.6s cubic-bezier(0.65, 0, 0.35, 1);
        }
        .auth-slot-panel.is-hidden-slot {
            opacity: 0;
            pointer-events: none;
            transform: scale(0.985);
        }
        .auth-slot-panel.is-active-slot {
            opacity: 1;
            pointer-events: auto;
            transform: scale(1);
        }
    }

    @media (max-width: 1023.98px) {
        .auth-slot-panel.is-mobile-hidden {
            display: none !important;
        }
        .auth-slot-panel.is-mobile-active {
            display: flex !important;
            animation: authMobileFade 0.35s ease-out forwards;
        }
    }

    @keyframes authMobileFade {
        from {
            opacity: 0;
            transform: translateY(8px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .auth-sliding-overlay,
        .auth-slot-panel,
        .auth-slot-panel.is-mobile-active {
            transition: none !important;
            animation: none !important;
        }
    }
</style>

<div id="auth-stage"
     data-auth-mode="<?php echo e($resolvedInitialMode); ?>"
     class="relative min-h-screen w-full bg-[#F5F7FA] flex flex-col lg:grid lg:grid-cols-2 lg:overflow-hidden">

    <!-- MOBILE HEADER BRANDING (Responsive fallback for screens < 1024px) -->
    <div class="lg:hidden bg-[#142B4A] px-4 sm:px-6 py-4 sm:py-5 text-white border-b border-[#1B355A] shrink-0">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shadow-xs text-white shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
            <div class="min-w-0">
                <span class="text-base sm:text-lg font-extrabold tracking-tight text-white block leading-tight truncate">Dadhen Mandiri</span>
                <p class="text-[11px] text-slate-300 font-medium truncate">Aplikasi Spreadsheet Kolaboratif Modern</p>
            </div>
        </div>
    </div>

    <!-- LEFT SLOT: REGISTER FORM (Shown when authMode === 'register') -->
    <div id="auth-register-slot"
         class="auth-slot-panel lg:col-start-1 lg:row-start-1 flex-1 lg:flex-none flex items-center justify-center p-4 sm:p-10 bg-[#F5F7FA] overflow-y-auto <?php echo e($resolvedInitialMode === 'register' ? 'is-active-slot is-mobile-active' : 'is-hidden-slot is-mobile-hidden'); ?>"
         aria-hidden="<?php echo e($resolvedInitialMode === 'register' ? 'false' : 'true'); ?>">
        <div class="w-full max-w-md bg-white border border-[#E5EAF0] rounded-2xl p-5 sm:p-8 shadow-sm my-auto">

            <div class="mb-5 sm:mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-[#263445] tracking-tight">Daftar Akun Baru</h2>
                <p class="text-xs sm:text-sm text-[#7B8794] mt-1">Lengkapi data untuk bergabung ke ruang kerja Dadhen Mandiri</p>
            </div>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($registerHasErrors): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-[#FEE2E2] border border-red-200 text-[#991b1b] text-xs space-y-1">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <p class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span><?php echo e($error); ?></span>
                        </p>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <form action="<?php echo e(route('register')); ?>" method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="_auth_mode" value="register">

                <div>
                    <label for="register_name" class="block text-xs font-semibold text-[#263445] mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input id="register_name" type="text" name="name" value="<?php echo e(old('_auth_mode') === 'register' ? old('name') : ''); ?>" required placeholder="cth: Dheni Pratama"
                           class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="register_email" class="block text-xs font-semibold text-[#263445] mb-1.5">Email <span class="text-rose-500">*</span></label>
                        <input id="register_email" type="email" name="email" value="<?php echo e(old('_auth_mode') === 'register' ? old('email') : ''); ?>" required placeholder="nama@email.com"
                               class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                    </div>
                    <div>
                        <label for="register_whatsapp" class="block text-xs font-semibold text-[#263445] mb-1.5">WhatsApp</label>
                        <input id="register_whatsapp" type="text" name="whatsapp" value="<?php echo e(old('_auth_mode') === 'register' ? old('whatsapp') : ''); ?>" placeholder="cth: 0853 3100 3356"
                               class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="register_password" class="block text-xs font-semibold text-[#263445] mb-1.5">Password <span class="text-rose-500">*</span></label>
                        <input id="register_password" type="password" name="password" required placeholder="••••••••"
                               class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                    </div>
                    <div>
                        <label for="register_password_confirmation" class="block text-xs font-semibold text-[#263445] mb-1.5">Konfirmasi Password <span class="text-rose-500">*</span></label>
                        <input id="register_password_confirmation" type="password" name="password_confirmation" required placeholder="••••••••"
                               class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#142B4A] hover:bg-[#1B355A] active:bg-[#0E2038] text-white font-bold text-xs sm:text-sm shadow-xs transition-all duration-200 hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                        Daftar &amp; Masuk ke Dasbor
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-[#E5EAF0] text-center">
                <p class="text-xs text-[#7B8794]">
                    Sudah memiliki akun?
                    <button type="button"
                            data-switch-auth="login"
                            class="font-bold text-[#142B4A] hover:underline ml-1 cursor-pointer bg-transparent border-0 p-0">
                        Masuk ke Akun
                    </button>
                </p>
            </div>
        </div>
    </div>

    <!-- RIGHT SLOT: LOGIN FORM (Default mode: authMode === 'login') -->
    <div id="auth-login-slot"
         class="auth-slot-panel lg:col-start-2 lg:row-start-1 flex-1 lg:flex-none flex items-center justify-center p-4 sm:p-10 bg-[#F5F7FA] overflow-y-auto <?php echo e($resolvedInitialMode === 'login' ? 'is-active-slot is-mobile-active' : 'is-hidden-slot is-mobile-hidden'); ?>"
         aria-hidden="<?php echo e($resolvedInitialMode === 'login' ? 'false' : 'true'); ?>">
        <div class="w-full max-w-md bg-white border border-[#E5EAF0] rounded-2xl p-5 sm:p-8 shadow-sm my-auto">

            <div class="mb-5 sm:mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-[#263445] tracking-tight">Selamat Datang Kembali</h2>
                <p class="text-xs sm:text-sm text-[#7B8794] mt-1">Masuk dengan email dan password akun Anda</p>
            </div>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('info')): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 text-xs">
                    <?php echo e(session('info')); ?>

                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($loginHasErrors): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-[#FEE2E2] border border-red-200 text-[#991b1b] text-xs flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span><?php echo e($errors->first()); ?></span>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <form action="<?php echo e(route('login')); ?>" method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="_auth_mode" value="login">

                <div>
                    <label for="login_email" class="block text-xs font-semibold text-[#263445] mb-1.5">Email Akun</label>
                    <input id="login_email" type="email" name="email" value="<?php echo e(old('_auth_mode', 'login') === 'login' ? old('email') : ''); ?>" required autofocus placeholder="nama@email.com"
                           class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                </div>

                <div>
                    <label for="login_password" class="block text-xs font-semibold text-[#263445] mb-1.5">Password</label>
                    <input id="login_password" type="password" name="password" required placeholder="••••••••"
                           class="w-full text-xs sm:text-sm px-3.5 py-2.5 bg-[#EDF3FC] focus:bg-white border border-[#DCE6F3] rounded-xl text-[#263445] placeholder-[#7B8794] focus:outline-none focus:ring-2 focus:ring-[#142B4A]/15 focus:border-[#142B4A] transition-colors">
                </div>

                <div class="flex items-center justify-between text-xs text-[#7B8794] pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-[#DCE6F3] text-[#142B4A] focus:ring-[#142B4A]">
                        <span>Ingat sesi masuk</span>
                    </label>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#142B4A] hover:bg-[#1B355A] active:bg-[#0E2038] text-white font-bold text-xs sm:text-sm shadow-xs transition-all duration-200 hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                        Masuk ke Akun
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-[#E5EAF0] text-center">
                <p class="text-xs text-[#7B8794]">
                    Belum memiliki akun?
                    <button type="button"
                            data-switch-auth="register"
                            class="font-bold text-[#142B4A] hover:underline ml-1 cursor-pointer bg-transparent border-0 p-0">
                        Daftar Akun Baru
                    </button>
                </p>
            </div>
        </div>
    </div>

    <!-- DESKTOP SLIDING OVERLAY PANEL (Navy #142B4A Identity — translates smoothly between Left & Right) -->
    <div id="auth-branding-overlay"
         class="hidden lg:flex lg:w-1/2 lg:absolute lg:inset-y-0 lg:left-0 z-20 bg-[#142B4A] p-12 text-white flex-col justify-between overflow-hidden shadow-xl auth-sliding-overlay <?php echo e($resolvedInitialMode === 'register' ? 'is-register border-l border-[#1B355A]' : 'is-login border-r border-[#1B355A]'); ?>">
        <!-- Subtle Ambient Lighting -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-white/5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-sky-400/10 rounded-full blur-3xl pointer-events-none"></div>

        <!-- Brand Header -->
        <div class="relative z-10 flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center shadow-xs text-white font-black text-2xl tracking-wider ring-2 ring-white/10 shrink-0">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
            <div>
                <span class="text-2xl font-extrabold tracking-tight text-white block leading-tight">Dadhen Mandiri</span>
                <p class="text-xs text-slate-300 font-medium mt-0.5">Aplikasi Spreadsheet Kolaboratif Modern</p>
            </div>
        </div>

        <!-- Middle Quote & Short Description (Balanced Vertical Alignment) -->
        <div class="relative z-10 my-auto py-10">
            <h1 class="text-3xl xl:text-4xl font-extrabold tracking-tight text-white leading-tight">
                "Kelola spreadsheet dokumen, anggaran, dan proyek tim Anda dalam satu ruang kerja fleksibel."
            </h1>
            <p class="mt-5 text-slate-300 text-sm leading-relaxed max-w-lg">
                Masuk ke workspace tim Anda. Atur dokumen lembar kerja multi-sheet lengkap dengan formula otomatis, format sel, dan kolaborasi terpadu bersama tim Anda.
            </p>
        </div>

        <!-- Footer (Copyright Only) -->
        <div class="relative z-10 flex items-center text-xs text-slate-300 border-t border-white/10 pt-6">
            <span>&copy; <?php echo e(date('Y')); ?> Dadhen Mandiri. Hak Cipta Dilindungi.</span>
        </div>
    </div>

</div>

<script>
    (function () {
        const stage = document.getElementById('auth-stage');
        const overlay = document.getElementById('auth-branding-overlay');
        const loginSlot = document.getElementById('auth-login-slot');
        const registerSlot = document.getElementById('auth-register-slot');

        if (!stage || !overlay || !loginSlot || !registerSlot) return;

        function setInteractiveState(slot, active) {
            slot.setAttribute('aria-hidden', active ? 'false' : 'true');
            if ('inert' in slot) {
                slot.inert = !active;
            }
        }

        function switchAuthMode(nextMode, updateHistory = true) {
            const isRegister = nextMode === 'register';
            stage.dataset.authMode = isRegister ? 'register' : 'login';

            overlay.classList.toggle('is-register', isRegister);
            overlay.classList.toggle('is-login', !isRegister);
            overlay.classList.toggle('border-l', isRegister);
            overlay.classList.toggle('border-r', !isRegister);

            loginSlot.classList.toggle('is-active-slot', !isRegister);
            loginSlot.classList.toggle('is-hidden-slot', isRegister);
            loginSlot.classList.toggle('is-mobile-active', !isRegister);
            loginSlot.classList.toggle('is-mobile-hidden', isRegister);

            registerSlot.classList.toggle('is-active-slot', isRegister);
            registerSlot.classList.toggle('is-hidden-slot', !isRegister);
            registerSlot.classList.toggle('is-mobile-active', isRegister);
            registerSlot.classList.toggle('is-mobile-hidden', !isRegister);

            setInteractiveState(loginSlot, !isRegister);
            setInteractiveState(registerSlot, isRegister);

            document.title = (isRegister ? 'Daftar Akun Baru' : 'Masuk') + ' — Dadhen Mandiri — Aplikasi Spreadsheet Kolaboratif Modern';

            if (updateHistory && window.history && typeof window.history.replaceState === 'function') {
                const targetUrl = isRegister ? '/?mode=register' : '/';
                if (window.location.pathname === '/' || window.location.pathname === '/login') {
                    const cleanPath = window.location.pathname === '/login'
                        ? (isRegister ? '/login?mode=register' : '/login')
                        : targetUrl;
                    window.history.replaceState({ authMode: stage.dataset.authMode }, '', cleanPath);
                }
            }
        }

        document.querySelectorAll('[data-switch-auth]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-switch-auth');
                switchAuthMode(target, true);
            });
        });

        setInteractiveState(loginSlot, stage.dataset.authMode === 'login');
        setInteractiveState(registerSlot, stage.dataset.authMode === 'register');
    })();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', ['title' => ($initialMode ?? 'login') === 'register' ? 'Daftar Akun Baru — Dadhen Mandiri' : 'Masuk — Dadhen Mandiri'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/auth/auth.blade.php ENDPATH**/ ?>