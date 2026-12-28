

<?php $__env->startSection('content'); ?>
<div class="flex-1 flex flex-col min-h-0 min-w-0 bg-[#F5F7FA]">
    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('meal-allowance-workspace', ['monthlyWorkspaceId' => $monthlyWorkspace->id]);

$__key = null;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-4178117473-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', [
    'title' => 'Uang Makan ' . $monthlyWorkspace->name . ' ' . $opYear->year . ' — Dadhen Mandiri',
    'fullHeightMain' => true,
    'workspaceHeading' => $monthlyWorkspace->name . ' ' . $opYear->year,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/meal-allowance/workspace.blade.php ENDPATH**/ ?>