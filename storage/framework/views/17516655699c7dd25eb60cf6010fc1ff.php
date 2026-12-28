
<tr>
    <th class="sheet-corner">#</th>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($colIndex = 1; $colIndex <= $columnCount; $colIndex++): ?>
        <?php $freezeLeft = $freezeLefts[$colIndex] ?? null; ?>
        <th class="sheet-letter<?php echo e($freezeLeft !== null ? ' sheet-freeze' : ''); ?>"
            <?php if($freezeLeft !== null): ?> style="left: <?php echo e($freezeLeft); ?>px; z-index: 55;" <?php endif; ?>>
            <?php echo e(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex)); ?>

        </th>
    <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</tr>
<?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/livewire/partials/sheet-column-letters.blade.php ENDPATH**/ ?>