<div class="meal-allowance-workspace-root spreadsheet-surface relative flex-1 flex flex-col min-h-0 min-w-0 bg-white"
     @meal-allowance-conflict.window="handleConflict($event.detail)"
     x-data="mealAllowanceWorkspaceController($wire, {
        isLocked: <?php echo e($isLocked ? 'true' : 'false'); ?>,
        workspaceId: <?php echo e($monthlyWorkspaceId); ?>,
        saveUrl: <?php echo \Illuminate\Support\Js::from(route('meal-allowance.cells.save'))->toHtml() ?>,
        channelName: <?php echo \Illuminate\Support\Js::from('meal-allowance.workspace.' . $monthlyWorkspaceId)->toHtml() ?>,
        deleteConfirmMessage: 'Hapus baris ini beserta seluruh datanya secara permanen?',
        cellVersions: <?php echo \Illuminate\Support\Js::from($cellVersions ?? [])->toHtml() ?>
     })">
    <style>
        .meal-sheet-scroll {
            overflow: auto;
            position: relative;
            isolation: isolate;
            overscroll-behavior: contain;
            background: #e2e8f0;
        }
        .meal-sheet-table {
            position: relative;
            z-index: 0;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            width: max-content;
            font-family: Calibri, 'Segoe UI', Inter, Arial, sans-serif;
            font-size: 12.5px;
            color: #000;
            background: #fff;
        }
        /* Sticky on <thead> is the reliable vertical-scroll anchor in Chromium
           and WebKit. Individual cells keep their own offsets as a fallback,
           while the table header stays together with # and NO. */
        .meal-sheet-table thead {
            position: sticky;
            top: 0;
            z-index: 55;
        }
        .meal-sheet-table th,
        .meal-sheet-table td {
            height: 32px;
            padding: 2px 6px;
            box-sizing: border-box;
            border-right: 1px solid var(--meal-border, #a8bdd0);
            border-bottom: 1px solid var(--meal-border, #a8bdd0);
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }
        .meal-sheet-table tr > *:first-child {
            border-left: 1px solid var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table thead tr:first-child > * {
            border-top: 1px solid var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table .meal-corner,
        .meal-sheet-table .meal-row-number-header,
        .meal-sheet-table .meal-row-number {
            position: sticky !important;
            left: 0;
            width: 48px;
            min-width: 48px;
            max-width: 48px;
            padding: 0 4px;
            text-align: center;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            user-select: none;
        }
        /* Keep the two row-label headers visible in the scroll viewport.  The
           explicit backgrounds and inset hairline shadows prevent borders from
           vanishing at fractional DPI or when scrolling horizontally/vertically. */
        .meal-sheet-table .meal-corner {
            top: 0;
            z-index: 65;
            padding: 0;
            background: var(--meal-column-label);
            color: var(--meal-header-text);
            box-shadow: inset 1px 1px 0 var(--meal-border, #a8bdd0), inset -1px -1px 0 var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table .meal-row-number-header {
            top: 24px;
            z-index: 64;
            height: 34px;
            background: var(--meal-header);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            box-shadow: inset 1px 0 0 var(--meal-border, #a8bdd0), inset -1px -1px 0 var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table .meal-row-number {
            z-index: 40;
            background: var(--meal-cell);
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            box-shadow: inset 1px 0 0 var(--meal-border, #a8bdd0), inset -1px 0 0 var(--meal-border, #a8bdd0), inset 0 -1px 0 var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table .meal-row-number button {
            background: transparent;
            border: 0;
            color: inherit;
            cursor: pointer;
            font: inherit;
        }
        .meal-sheet-table .meal-row-number button:hover { color: #e11d48; }
        .meal-sheet-table .meal-column-letter {
            position: sticky;
            top: 0;
            z-index: 56;
            height: 24px;
            padding: 0 4px;
            background: #fff;
            color: #64748b;
            border-color: var(--meal-border, #a8bdd0);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            box-shadow: inset 0 1px 0 var(--meal-border, #a8bdd0), inset -1px -1px 0 var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table .meal-column-letter.meal-core-column {
            background: var(--meal-column-label);
            color: var(--meal-header-text);
        }
        .meal-sheet-table .meal-data-header {
            position: sticky;
            top: 24px;
            z-index: 55;
            height: 34px;
            background: #fff;
            color: #142b4a;
            text-align: center;
            font-family: Calibri, 'Segoe UI', Inter, Arial, sans-serif;
            font-size: 13px;
            font-weight: 700;
            box-shadow: inset -1px -1px 0 var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table .meal-data-header.meal-core-column {
            background: var(--meal-header);
            color: #fff;
        }
        .meal-sheet-table .meal-column-letter.meal-frozen {
            left: 48px;
            z-index: 58;
        }
        .meal-sheet-table .meal-data-header.meal-frozen {
            left: 48px;
            z-index: 57;
        }
        .meal-sheet-table .meal-cell {
            height: 38px;
            background: var(--meal-cell);
            cursor: cell;
        }
        .meal-sheet-table .meal-core-row .meal-row-number,
        .meal-sheet-table .meal-core-cell {
            background: var(--meal-cell);
        }
        .meal-sheet-table .meal-core-row:nth-child(even) .meal-row-number,
        .meal-sheet-table .meal-core-row:nth-child(even) .meal-core-cell {
            background: var(--meal-cell-alt);
        }
        .meal-sheet-table .meal-core-cell:hover { background: var(--meal-hover) !important; }
        .meal-sheet-table .meal-cell.is-selected {
            z-index: 22;
            box-shadow: inset 0 0 0 2px #0284c7;
        }
        .meal-sheet-table .meal-cell.is-meal-cell-invalid {
            box-shadow: inset 0 0 0 2px #e11d48 !important;
            background: rgba(255, 228, 230, 0.72) !important;
        }
        .meal-sheet-table .meal-cell.is-meal-remote-editing {
            z-index: 21;
            box-shadow: inset 0 0 0 2px #7c3aed !important;
            background: rgba(245, 243, 255, 0.72) !important;
            position: relative;
        }
        .meal-sheet-table .meal-cell.is-meal-remote-editing::after {
            content: attr(data-remote-editor);
            position: absolute;
            top: 0;
            right: 2px;
            font-size: 9px;
            line-height: 12px;
            font-weight: 700;
            color: #ffffff;
            background-color: #7c3aed;
            padding: 0 4px;
            border-bottom-left-radius: 4px;
            pointer-events: none;
            max-width: 90px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            z-index: 30;
        }
        .meal-sheet-table .meal-cell.is-selected:not(.meal-frozen) { position: relative; }
        .meal-sheet-table .meal-frozen {
            position: sticky;
            left: 48px;
            z-index: 15;
        }
        .meal-sheet-table tbody .meal-cell.meal-frozen {
            z-index: 35;
        }
        .meal-sheet-table tbody .meal-cell.meal-frozen:not(.is-selected):not(.is-meal-cell-invalid):not(.is-meal-remote-editing) {
            box-shadow: inset -1px 0 0 var(--meal-border, #a8bdd0), inset 0 -1px 0 var(--meal-border, #a8bdd0);
        }
        .meal-sheet-table tbody .meal-cell.meal-frozen.is-selected {
            position: sticky;
            left: 48px;
            z-index: 36;
        }
        .meal-sheet-table .meal-total-row th,
        .meal-sheet-table .meal-total-row td {
            height: 40px;
        }
        .meal-sheet-table .meal-total-row .meal-total-main {
            height: 40px;
            background: var(--meal-total) !important;
            color: #fff;
            font-weight: 800;
            border-top: 2px solid var(--meal-header);
        }
        .meal-sheet-table .meal-total-label {
            text-align: right;
            padding-right: 10px;
        }
        .meal-sheet-table .meal-total-price { text-align: right; }
        .meal-sheet-table .meal-empty { cursor: cell; background: #fff !important; }
        .meal-sheet-table .meal-total-actions {
            padding: 2px 6px;
            background: #f8fafc;
        }
        .meal-block {
            width: max-content;
            margin-bottom: 12px;
            --meal-header: #28506a;
            --meal-header-text: #142b4a;
            --meal-column-label: #e4f0fb;
            --meal-cell: #edf5fb;
            --meal-cell-alt: #e3eff8;
            --meal-hover: #d5eafa;
            --meal-total: #386e87;
            --meal-border: #a8bdd0;
        }
        .meal-block.meal-theme-dark {
            --meal-header: #173b63;
            --meal-header-text: #142b4a;
            --meal-column-label: #dce8f4;
            --meal-cell: #e8f0f8;
            --meal-cell-alt: #dce7f2;
            --meal-hover: #cadbec;
            --meal-total: #173b63;
            --meal-border: #95abc2;
        }
        .meal-block .meal-sheet-table th,
        .meal-block .meal-sheet-table td {
            border-color: var(--meal-border);
        }
        .meal-add-table {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            height: 27px;
            padding: 0 9px;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            background: #fff;
            color: #142b4a;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .meal-add-table:hover:not(:disabled) { background: #eff6ff; border-color: #64748b; }
        .meal-add-table.is-busy:disabled { opacity: .7; cursor: wait; }
        .meal-add-table.is-locked:disabled { opacity: .55; cursor: not-allowed; }
        .meal-formula-input:focus {
            outline: none;
            background: #f0f9ff;
            border-color: #7dd3fc;
        }
        @media (max-width: 640px) {
            .meal-toolbar-label { display: none; }
        }
    </style>

    <?php
        $letters = range('A', 'Z');
        $dataColumns = [
            'A' => ['title' => 'TANGGAL', 'width' => 170],
            'B' => ['title' => 'NAMA BARANG', 'width' => 300],
            'C' => ['title' => 'JUMLAH/KG', 'width' => 170],
            'D' => ['title' => 'HARGA', 'width' => 210],
        ];
    ?>

    <div class="h-10 bg-white border-b border-slate-200 px-3 flex items-center gap-2 text-xs shrink-0 shadow-2xs formula-bar-container"
         style="position:sticky;top:0;z-index:70;border-top:2px solid #059669;">
        <div class="w-16 h-7 bg-slate-100 border border-slate-300 rounded flex items-center justify-center font-mono font-bold text-slate-800 shadow-inner shrink-0"
             x-text="activeCoord">A1</div>
        <div class="px-1.5 font-mono font-bold italic text-slate-400 select-none shrink-0">fx</div>
        <span class="w-px h-5 bg-slate-200 shrink-0"></span>
        <input type="text"
               x-ref="formulaBar"
               x-model="activeValue"
               @focus="isFormulaFocused = true"
               @input="handleFormulaInput()"
               @keydown.enter.prevent="saveActiveCell()"
               @keydown.tab.prevent="handleFormulaTab($event.shiftKey)"
               @keydown.escape.prevent="handleFormulaEscape()"
               @blur="handleFormulaBlur()"
               :readonly="!canEdit || isLocked"
               :placeholder="canEdit ? 'Masukkan nilai di sini, lalu tekan Enter' : 'Pilih sel yang bisa diedit untuk memasukkan nilai'"
               class="meal-formula-input flex-1 min-w-0 h-7 px-2.5 bg-transparent border border-transparent rounded text-slate-800 font-mono text-xs">

        <div x-show="remoteTypingSummary" x-cloak class="hidden md:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-violet-50 text-violet-700 border border-violet-200 text-[11px] font-medium shrink-0 max-w-[220px] truncate">
            <span class="w-1.5 h-1.5 rounded-full bg-violet-500 animate-pulse shrink-0"></span>
            <span class="truncate" x-text="remoteTypingSummary"></span>
        </div>

        <a href="<?php echo e(route('company.workspace', [$workspaceYear, $workspaceMonth])); ?>"
           @click.prevent="navigateTo($el.href)"
           class="px-2.5 py-1 rounded-lg bg-[#142B4A] hover:bg-[#1D3A63] text-white text-[11px] font-semibold flex items-center gap-1.5 shrink-0 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
            </svg>
            Analisa
        </a>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()?->isOwner()): ?>
            <a href="<?php echo e(route('payroll.workspace', [$workspaceYear, $workspaceMonth, 'absensi'])); ?>"
               @click.prevent="navigateTo($el.href)"
               class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold flex items-center gap-1.5 shrink-0 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Payroll
            </a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <a href="<?php echo e(route('meal-allowance.export', [$workspaceYear, $workspaceMonth])); ?>"
           @click.prevent="navigateTo($el.href)"
           class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold flex items-center gap-1.5 shrink-0"
           title="Unduh backup Uang Makan dalam format Excel">
            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
            </svg>
            <span class="meal-toolbar-label">Backup Spreadsheet</span>
        </a>
        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium border shrink-0"
             :class="{
                'bg-emerald-50 text-emerald-700 border-emerald-200/60': saveState === 'saved',
                'bg-amber-50 text-amber-700 border-amber-200': saveState === 'saving',
                'bg-rose-50 text-rose-700 border-rose-200': saveState === 'error'
             }">
            <span class="w-1.5 h-1.5 rounded-full"
                  :class="{
                    'bg-emerald-500': saveState === 'saved',
                    'bg-amber-500 animate-pulse': saveState === 'saving',
                    'bg-rose-500': saveState === 'error'
                  }"></span>
            <span x-text="saveState === 'saving' ? 'Memproses...' : (saveState === 'error' ? 'Gagal menyimpan' : 'Tersimpan')">Tersimpan</span>
        </div>
    </div>
    <div x-show="saveMessage" x-cloak class="px-3 py-1 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs shrink-0 flex items-center justify-between gap-2">
        <span x-text="saveMessage"></span>
        <button type="button"
                @click="retryFailedSaves()"
                class="px-2 py-0.5 rounded bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold shrink-0">
            Coba Simpan Lagi
        </button>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['value'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="px-3 py-1 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs shrink-0"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <div class="flex-1 flex flex-col min-h-0 min-w-0 p-2 sm:p-3 overflow-hidden">
        <div class="meal-sheet-scroll flex-1 min-h-0 min-w-0">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tables; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tableIndex => $table): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $themeClass = $tableIndex % 2 === 0 ? 'meal-theme-light' : 'meal-theme-dark'; ?>
                <div class="meal-block <?php echo e($themeClass); ?>" wire:key="meal-table-<?php echo e($table['id']); ?>">
                    <table class="meal-sheet-table">
                        <colgroup>
                            <col style="width:48px;min-width:48px;max-width:48px">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $colWidth = $dataColumns[$letter]['width'] ?? ($letter === 'E' ? 148 : 120); ?>
                                <col style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px">
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </colgroup>
                        <thead class="meal-sticky-header">
                            <tr>
                                <th class="meal-corner">#</th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $isCoreColumn = in_array($letter, ['A', 'B', 'C', 'D'], true);
                                        $colWidth = $dataColumns[$letter]['width'] ?? ($letter === 'E' ? 148 : 120);
                                    ?>
                                    <th class="meal-column-letter <?php echo e($isCoreColumn ? 'meal-core-column' : ''); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                        wire:key="meal-letter-<?php echo e($table['id']); ?>-<?php echo e($letter); ?>"
                                        style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px">
                                        <?php echo e($letter); ?>

                                    </th>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                            <tr>
                                <th class="meal-row-number-header">NO</th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $column = $dataColumns[$letter] ?? null;
                                        $colWidth = $column['width'] ?? ($letter === 'E' ? 148 : 120);
                                    ?>
                                    <th class="meal-data-header <?php echo e(isset($column) ? 'meal-core-column' : ''); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                        @click="selectCell('<?php echo e($letter); ?>1', null, <?php echo \Illuminate\Support\Js::from($column['title'] ?? '')->toHtml() ?>, null, <?php echo e($table['id']); ?>, $el)"
                                        style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px">
                                        <?php echo e($column['title'] ?? ''); ?>

                                    </th>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $table['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $sheetRow = $index + 2; ?>
                                <tr wire:key="meal-row-<?php echo e($table['id']); ?>-<?php echo e($index); ?>" class="meal-core-row">
                                    <th class="meal-row-number">
                                        <button type="button"
                                                @click.stop="deleteRow(<?php echo e($table['id']); ?>, <?php echo e($index); ?>)"
                                                :disabled="isLocked || isRowMutation"
                                                title="Hapus baris ini"
                                                aria-label="Hapus baris <?php echo e($index + 1); ?>"
                                                class="w-full h-full p-0 disabled:cursor-not-allowed disabled:opacity-50">
                                            <?php echo e($index + 1); ?>

                                        </button>
                                    </th>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $fieldByLetter = ['A' => 'purchase_date', 'B' => 'item_name', 'C' => 'quantity_kg', 'D' => 'price'];
                                            $field = $fieldByLetter[$letter] ?? null;
                                            $rawValue = match ($letter) {
                                                'A' => $row['purchase_date'],
                                                'B' => $row['item_name'],
                                                'C' => $row['quantity_kg'],
                                                'D' => $row['price'],
                                                default => '',
                                            };
                                            $value = match ($letter) {
                                                'A' => $row['purchase_date'],
                                                'B' => $row['item_name'],
                                                'C' => $row['quantity_kg'],
                                                'D' => $row['price'] !== '' ? 'Rp ' . number_format((float) $row['price'], 0, ',', '.') : '',
                                                default => '',
                                            };
                                            $coord = $letter . $sheetRow;
                                            $colWidth = $dataColumns[$letter]['width'] ?? ($letter === 'E' ? 148 : 120);
                                        ?>
                                        <td wire:key="meal-cell-<?php echo e($table['id']); ?>-<?php echo e($coord); ?>"
                                            @click="selectCell('<?php echo e($coord); ?>', <?php echo \Illuminate\Support\Js::from($field)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($rawValue)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($field ? $index : null)->toHtml() ?>, <?php echo e($table['id']); ?>, $el)"
                                            class="meal-cell <?php echo e($field ? 'meal-core-cell' : 'meal-empty'); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                            data-meal-table-id="<?php echo e($table['id']); ?>"
                                            data-meal-index="<?php echo e($field ? $index : ''); ?>"
                                            data-meal-field="<?php echo e($field ?? ''); ?>"
                                            data-raw-value="<?php echo e($rawValue); ?>"
                                            data-meal-coordinate="<?php echo e($coord); ?>"
                                            title="<?php echo e($field ? 'Klik sel, lalu edit melalui formula bar' : ''); ?>"
                                            style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px;text-align:<?php echo e(in_array($letter, ['C','D'], true) ? 'right' : 'left'); ?>">
                                            <?php echo e($value); ?>

                                        </td>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <tr class="meal-total-row" wire:key="meal-total-row-<?php echo e($table['id']); ?>">
                                <th class="meal-row-number meal-total-main"><?php echo e($table['row_count'] + 1); ?></th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $totalValue = match ($letter) {
                                            'C' => 'TOTAL',
                                            'D' => 'Rp ' . number_format($table['total'], 0, ',', '.'),
                                            default => '',
                                        };
                                        $totalClass = $letter === 'C' ? 'meal-total-label' : ($letter === 'D' ? 'meal-total-price' : '');
                                        $coord = $letter . ($table['row_count'] + 2);
                                        $colWidth = $dataColumns[$letter]['width'] ?? ($letter === 'E' ? 148 : 120);
                                    ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($letter === 'E' && $tableIndex === count($tables) - 1): ?>
                                        <td class="meal-cell meal-total-actions"
                                            style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px">
                                            <button type="button"
                                                    class="meal-add-table"
                                                    :class="{ 'is-locked': isLocked, 'is-busy': !isLocked && isRowMutation }"
                                                    @click.prevent="addRow(<?php echo e($table['id']); ?>)"
                                                    :disabled="isLocked || isRowMutation">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"></path>
                                                </svg>
                                                TAMBAH BARIS
                                            </button>
                                        </td>
                                    <?php else: ?>
                                        <td @click="selectCell('<?php echo e($coord); ?>', null, <?php echo \Illuminate\Support\Js::from($totalValue)->toHtml() ?>, null, <?php echo e($table['id']); ?>, $el)"
                                            <?php if($letter === 'D'): ?> data-meal-total-id="<?php echo e($table['id']); ?>" <?php endif; ?>
                                            class="meal-cell <?php echo e(in_array($letter, ['A', 'B', 'C', 'D'], true) ? 'meal-total-main' : 'meal-empty'); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?> <?php echo e($totalClass); ?>"
                                            style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px">
                                            <?php echo e($totalValue); ?>

                                        </td>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($gridOffset = 1; $gridOffset <= 14; $gridOffset++): ?>
                                <?php $gridRow = $table['row_count'] + 2 + $gridOffset; ?>
                                <tr wire:key="meal-empty-row-<?php echo e($table['id']); ?>-<?php echo e($gridRow); ?>">
                                    <th class="meal-row-number"><?php echo e($gridRow - 1); ?></th>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php $colWidth = $dataColumns[$letter]['width'] ?? ($letter === 'E' ? 148 : 120); ?>
                                        <td wire:key="meal-empty-cell-<?php echo e($table['id']); ?>-<?php echo e($letter); ?>-<?php echo e($gridRow); ?>"
                                            @click="selectCell('<?php echo e($letter); ?><?php echo e($gridRow); ?>', null, '', null, <?php echo e($table['id']); ?>, $el)"
                                            class="meal-cell meal-empty <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                            style="width:<?php echo e($colWidth); ?>px;min-width:<?php echo e($colWidth); ?>px;max-width:<?php echo e($colWidth); ?>px">
                                        </td>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </tr>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/livewire/meal-allowance-workspace.blade.php ENDPATH**/ ?>