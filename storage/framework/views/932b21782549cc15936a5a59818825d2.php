<div class="overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm">
        <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 font-semibold text-[11px] uppercase tracking-wider">
                <th class="py-3 px-4">Waktu (WIB)</th>
                <th class="py-3 px-4">Aktor</th>
                <th class="py-3 px-4">Tindakan</th>
                <th class="py-3 px-4">Resource</th>
                <th class="py-3 px-4">Deskripsi Aktivitas</th>
                <th class="py-3 px-4 text-right">Detail</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100" x-data="{ expandedRow: null }">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $badgeStyle = match($log->action) {
                        'login' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'logout' => 'bg-slate-100 text-slate-700 border-slate-200',
                        'user_created' => 'bg-sky-50 text-sky-700 border-sky-200',
                        'user_updated' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'role_changed' => 'bg-purple-50 text-purple-700 border-purple-200',
                        'user_activated' => 'bg-teal-50 text-teal-700 border-teal-200',
                        'user_deactivated' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'password_reset' => 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200',
                        'year_created' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'year_archived' => 'bg-orange-50 text-orange-700 border-orange-200',
                        'year_restored' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200'
                    };
                ?>
                <tr class="hover:bg-slate-50/60 transition-colors">
                    <td class="py-3.5 px-4 font-mono text-xs text-slate-500 whitespace-nowrap">
                        <?php echo e($log->created_at ? $log->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i:s') : '-'); ?>

                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-[11px] shrink-0 border border-slate-200">
                                <?php echo e(strtoupper(substr($log->user_name ?? 'SYS', 0, 2))); ?>

                            </div>
                            <div>
                                <p class="font-semibold text-slate-900 text-xs leading-tight"><?php echo e($log->user_name ?? 'Sistem'); ?></p>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($log->actor): ?>
                                    <p class="text-[10px] text-slate-400 uppercase font-mono"><?php echo e($log->actor->role); ?></p>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold border <?php echo e($badgeStyle); ?>">
                            <?php echo e($log->action); ?>

                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($log->resource_type): ?>
                            <span class="font-semibold text-slate-800"><?php echo e($log->resource_type); ?></span>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($log->resource_id): ?>
                                <span class="text-slate-400 font-mono">#<?php echo e($log->resource_id); ?></span>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php else: ?>
                            <span class="text-slate-400">-</span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-700">
                        <?php echo e($log->description); ?>

                    </td>
                    <td class="py-3.5 px-4 text-right">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($log->properties)): ?>
                            <button type="button" @click="expandedRow = (expandedRow === <?php echo e($log->id); ?> ? null : <?php echo e($log->id); ?>)"
                                    class="text-xs font-semibold text-sky-600 hover:text-sky-800 transition-colors cursor-pointer">
                                <span x-text="expandedRow === <?php echo e($log->id); ?> ? 'Tutup' : 'Lihat Data'"></span>
                            </button>
                        <?php else: ?>
                            <span class="text-slate-300 text-xs">-</span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </td>
                </tr>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($log->properties)): ?>
                    <tr x-show="expandedRow === <?php echo e($log->id); ?>" x-cloak class="bg-slate-50/80">
                        <td colspan="6" class="p-4 border-t border-slate-100">
                            <div class="bg-white p-3.5 rounded-xl border border-slate-200">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Metadata Aktivitas (Sanitized / No Secrets)</p>
                                <pre class="text-xs font-mono text-slate-800 bg-slate-50 p-3 rounded-lg overflow-x-auto whitespace-pre-wrap"><?php echo e(json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?></pre>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-400 text-xs">
                        Belum ada catatan aktivitas log yang sesuai dengan filter ini.
                    </td>
                </tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
    </table>
</div>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logs->hasPages()): ?>
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        <?php echo e($logs->links()); ?>

    </div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/company/activity_logs/partials/table.blade.php ENDPATH**/ ?>