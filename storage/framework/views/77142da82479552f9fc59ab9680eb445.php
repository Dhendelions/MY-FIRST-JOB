<div class="payroll-workspace-root flex-1 flex flex-col min-h-0 min-w-0 bg-slate-100"
     data-active-tab="<?php echo e($activeTab); ?>"
     x-data="payrollWorkspaceController($wire, <?php echo \Illuminate\Support\Js::from($isLocked)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($period->id)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($activeTab)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($collabVersions ?? [])->toHtml() ?>)"
     @payroll-saved.window="markSaved()"
     @payroll-save-error.window="markError($event.detail?.message || 'Gagal menyimpan')"
     @payroll-conflict.window="handleConflict($event.detail)"
     @keydown.ctrl.s.prevent="flushPending(true)">

    <style>
        .excel-sheet-wrap {
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            overflow: auto;
            position: relative;
            isolation: isolate;
            overscroll-behavior: contain;
        }
        .excel-table {
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            font-family: Calibri, 'Segoe UI', Inter, Arial, sans-serif;
            font-size: 12.5px;
            color: #000000;
            background: #ffffff;
            width: max-content;
        }
        .excel-table th,
        .excel-table td {
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            padding: 2px 5px;
            height: 22px;
            white-space: nowrap;
            box-sizing: border-box;
            background-clip: padding-box;
        }
        .excel-table tbody td:not(.sheet-freeze),
        .excel-table tfoot td:not(.sheet-freeze) {
            position: relative;
            z-index: 1;
        }
        .excel-table thead tr:first-child th,
        .excel-table tr.excel-top-border td {
            border-top: 1px solid #cbd5e1;
        }
        .excel-table tr > *:first-child {
            border-left: 1px solid #cbd5e1;
        }
        .ei,
        .excel-cell-input {
            width: 100%;
            height: 20px;
            border: none;
            outline: none;
            background: transparent;
            font-family: inherit;
            font-size: inherit;
            color: inherit;
            font-weight: inherit;
            padding: 0 3px;
            margin: 0;
        }
        .ei:focus,
        .excel-cell-input:focus {
            background-color: rgba(255, 255, 255, 0.92);
            box-shadow: inset 0 0 0 2px #0284c7;
        }
        .excel-cell-formula {
            cursor: cell;
        }
        .excel-cell-formula:hover {
            box-shadow: inset 0 0 0 1px rgba(2, 132, 199, 0.5);
        }
        .excel-bahnschrift {
            font-family: 'Bahnschrift Light SemiCondensed', 'Bahnschrift', 'Arial Narrow', 'Inter', sans-serif;
            font-size: 18px;
            font-weight: 700;
            height: 27px;
        }
        .excel-grid-blank,
        .excel-no-border-cell {
            border-right: 1px solid #e2e8f0 !important;
            border-bottom: 1px solid #e2e8f0 !important;
            background: #ffffff !important;
        }
        .excel-table thead th { background-color: #ffffff; }
        .sheet-letter {
            position: sticky;
            top: 0;
            z-index: 40;
            background: #f1f5f9 !important;
            color: #142b4a;
            border-right: 1px solid #cbd5e1 !important;
            border-bottom: 1px solid #cbd5e1 !important;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            height: 24px;
            padding: 0 4px;
        }
        .sheet-corner {
            position: sticky;
            top: 0;
            left: 0;
            z-index: 60 !important;
            background: #e2e8f0 !important;
            border-right: 1px solid #cbd5e1 !important;
            border-bottom: 1px solid #cbd5e1 !important;
            width: 40px;
            min-width: 40px;
            max-width: 40px;
            height: 24px;
            text-align: center;
            color: #64748b;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 10px;
            font-weight: 700;
        }
        .sheet-rownum {
            position: sticky;
            left: 0;
            z-index: 32 !important;
            background: #f1f5f9 !important;
            border-right: 1px solid #cbd5e1 !important;
            border-bottom: 1px solid #cbd5e1 !important;
            width: 40px;
            min-width: 40px;
            max-width: 40px;
            text-align: center;
            color: #64748b;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            font-weight: 600;
            user-select: none;
        }
        .excel-table thead tr.sheet-head > th { position: sticky; top: 24px; z-index: 35; }
        .excel-table thead tr.sheet-head-2 > th { position: sticky; top: 52px; z-index: 35; }
        .excel-table thead tr.sheet-head-3 > th { position: sticky; top: 80px; z-index: 35; }
        .excel-table thead tr.sheet-head > th:not([rowspan]),
        .excel-table thead tr.sheet-head-2 > th:not([rowspan]),
        .excel-table thead tr.sheet-head-3 > th:not([rowspan]) { height: 28px; }
        .excel-table thead tr.sheet-head > th.sheet-rownum,
        .excel-table thead tr.sheet-head-2 > th.sheet-rownum,
        .excel-table thead tr.sheet-head-3 > th.sheet-rownum { z-index: 58 !important; left: 0; }
        .sheet-freeze { position: sticky !important; z-index: 25 !important; background-clip: padding-box; }
        .excel-table thead .sheet-freeze { z-index: 50 !important; }
        .excel-table thead .sheet-letter.sheet-freeze { z-index: 55 !important; }
        .is-remote-payroll-editing {
            box-shadow: inset 0 0 0 2px #7c3aed !important;
            background-color: rgba(245, 243, 255, 0.55) !important;
            position: relative;
        }
        .is-remote-payroll-editing::after {
            content: attr(data-remote-editor);
            position: absolute;
            top: 0;
            right: 1px;
            font-size: 9px;
            line-height: 11px;
            font-weight: 700;
            color: #ffffff;
            background-color: #7c3aed;
            padding: 0 3px;
            border-bottom-left-radius: 3px;
            pointer-events: none;
            max-width: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            z-index: 30;
        }
    </style>

    <?php
        $tabPalettes = [
            'absensi' => ['label' => 'Absensi', 'active' => '#0284C7', 'idle' => '#E0F2FE', 'text' => '#0369A1'],
            'borongan' => ['label' => 'Borongan', 'active' => '#D97706', 'idle' => '#FEF3C7', 'text' => '#B45309'],
            'payroll' => ['label' => 'Payroll', 'active' => '#059669', 'idle' => '#D1FAE5', 'text' => '#047857'],
            'thr' => ['label' => 'THR', 'active' => '#7C3AED', 'idle' => '#EDE9FE', 'text' => '#6D28D9'],
        ];
        $activeAccent = $tabPalettes[$activeTab]['active'] ?? '#315E91';
    ?>

    <!-- 1. ANALISA-STYLE FORMULA BAR + BACKUP SPREADSHEET + AUTOSAVE STATUS -->
    <div class="h-10 bg-white border-b border-slate-200 px-3 flex items-center gap-2 text-xs shrink-0 shadow-2xs formula-bar-container"
         style="border-top: 2px solid <?php echo e($activeAccent); ?>;">
        <div class="w-16 h-7 bg-slate-100 border border-slate-300 rounded flex items-center justify-center font-mono font-bold text-slate-800 shadow-inner shrink-0"
             x-text="activeCoord || 'A1'"></div>

        <div class="px-1.5 font-mono font-bold italic text-slate-400 select-none shrink-0">fx</div>

        <span class="w-px h-5 bg-slate-200 shrink-0"></span>

        <div class="flex-1 min-w-0 flex items-center">
            <input type="text"
                   readonly
                   :value="activeFormula !== '' ? activeFormula : ''"
                   placeholder="Nilai atau formula sel aktif..."
                   class="w-full h-7 px-2.5 bg-transparent focus:outline-none text-slate-800 font-mono text-xs">
        </div>

        <!-- Navigasi ke Workspace Analisa -->
        <a href="<?php echo e(route('company.workspace', [$period->operationalYear->year, $period->monthlyWorkspace->month])); ?>"
           @click.prevent="flushPending(true).then(() => { window.location.href = $el.href; })"
           class="px-2.5 py-1 rounded-lg bg-[#142B4A] hover:bg-[#1D3A63] text-white text-[11px] font-semibold flex items-center gap-1.5 transition-colors shrink-0 shadow-2xs"
           title="Pindah ke Workspace Analisa">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
            </svg>
            <span>Analisa</span>
        </a>

        <a href="<?php echo e(route('meal-allowance.workspace', [$period->operationalYear->year, $period->monthlyWorkspace->month])); ?>"
           @click.prevent="flushPending(true).then(() => { window.location.href = $el.href; })"
           class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 text-[11px] font-semibold flex items-center gap-1.5 transition-colors shrink-0"
           title="Pindah ke Workspace Uang Makan">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 00-2-2zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
            <span>Uang Makan</span>
        </a>

        <!-- Backup Spreadsheet (.xlsx) -->
        <a href="<?php echo e(route('payroll.export', [$period->operationalYear->year, $period->monthlyWorkspace->month])); ?>"
           class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold flex items-center gap-1.5 transition-colors shrink-0"
           title="Backup Seluruh Spreadsheet (.xlsx)">
            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
            </svg>
            <span>Backup Spreadsheet</span>
        </a>

        <!-- Real-Time Collaboration Status & Typing Indicator -->
        <div x-show="remoteTypingSummary" x-cloak class="hidden md:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-violet-50 text-violet-700 border border-violet-200 text-[11px] font-medium shrink-0 max-w-[220px] truncate">
            <span class="w-1.5 h-1.5 rounded-full bg-violet-500 animate-pulse shrink-0"></span>
            <span class="truncate" x-text="remoteTypingSummary"></span>
        </div>

        <div class="hidden sm:flex items-center gap-1.5 px-2 py-1 rounded-full text-[11px] font-medium border shrink-0"
             :class="{
                'bg-sky-50 text-sky-700 border-sky-200/80': realtimeState === 'connected',
                'bg-amber-50 text-amber-700 border-amber-200': realtimeState === 'connecting' || realtimeState === 'reconnecting',
                'bg-slate-50 text-slate-500 border-slate-200': realtimeState !== 'connected' && realtimeState !== 'connecting' && realtimeState !== 'reconnecting'
             }"
             :title="onlineMembers.length ? ('Online: ' + onlineMembers.map(m => m.name).join(', ')) : 'Status koneksi real-time'">
            <span class="w-1.5 h-1.5 rounded-full shrink-0"
                  :class="{
                    'bg-sky-500': realtimeState === 'connected',
                    'bg-amber-500 animate-pulse': realtimeState === 'connecting' || realtimeState === 'reconnecting',
                    'bg-slate-400': realtimeState !== 'connected' && realtimeState !== 'connecting' && realtimeState !== 'reconnecting'
                  }"></span>
            <span x-text="onlineMembers.length > 0 ? (onlineMembers.length + ' Online') : (realtimeState === 'connected' ? 'Live' : 'Offline')"></span>
        </div>

        <!-- Auto-Save Indicator Pill (Memproses... -> Tersimpan) -->
        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium border shrink-0 transition-colors"
             :class="{
                'bg-emerald-50 text-emerald-700 border-emerald-200/60': saveState === 'saved',
                'bg-amber-50 text-amber-700 border-amber-200': saveState === 'saving' || saveState === 'dirty',
                'bg-rose-50 text-rose-700 border-rose-200': saveState === 'error'
             }">
            <span class="w-1.5 h-1.5 rounded-full"
                  :class="{
                    'bg-emerald-500': saveState === 'saved',
                    'bg-amber-500 animate-pulse': saveState === 'saving' || saveState === 'dirty',
                    'bg-rose-500': saveState === 'error'
                  }"></span>
            <span wire:loading wire:target="saveBatch,recalculateAll,switchTab,assignSelectedEmployees">Memproses...</span>
            <span wire:loading.remove wire:target="saveBatch,recalculateAll,switchTab,assignSelectedEmployees" x-text="saveLabel">Tersimpan</span>
        </div>
    </div>

    <!-- 2. WORKSHEET GRID BODY (1:1 EXCEL REPLICATION INSIDE ANALISA CHROME) -->
    <div class="flex-1 flex flex-col min-h-0 min-w-0 p-2 sm:p-3 overflow-hidden">

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($activeTab === 'absensi'): ?>
            <!-- ===================== SHEET 1: ABSENSI (1:1 EXCEL) ===================== -->
            <?php
                $cycleDates = $absensiData['cycle_dates'] ?? [];
                $sum = $absensiData['summary_totals'] ?? [];
                $highlightedSlots = [1, 2, 4, 5, 7, 8, 10, 11, 13, 14, 15, 16, 18, 19, 20, 21];
                $absColCount = 2 + (count($cycleDates) * 5) + 9;
            ?>

            <div class="excel-sheet-wrap flex-1 rounded-lg shadow-xs"
                 @focusin="handleCollabFocusIn($event)"
                 @focusout="handleCollabFocusOut($event)">
                <table class="excel-table"
                       data-grid="absensi"
                       @focusin="onAbsFocus($event)"
                       @input="onAbsInput($event)"
                       @keydown="handleGridKey($event)">
                    <colgroup>
                        <col style="width: 40px; min-width: 40px; max-width: 40px;">
                        <col style="width: 44px; min-width: 44px; max-width: 44px;">
                        <col style="width: 116px; min-width: 116px; max-width: 116px;">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $cycleDates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <col style="width: 58px;"><col style="width: 50px;"><col style="width: 56px;"><col style="width: 64px;"><col style="width: 52px;">
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <col style="width: 74px;"><col style="width: 68px;"><col style="width: 70px;"><col style="width: 70px;"><col style="width: 72px;"><col style="width: 72px;">
                        <col style="width: 82px;"><col style="width: 70px;"><col style="width: 82px;">
                    </colgroup>
                    <thead>
                        <?php echo $__env->make('livewire.partials.sheet-column-letters', [
                            'columnCount' => $absColCount,
                            'freezeLefts' => [1 => 40, 2 => 84],
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <!-- Row 1: Merged A1:A2, B1:B2, Day Groups C1:G1..EW1:FA1, FB1:FG1 TOTAL, FH1:FH2, FI1:FI2, FJ1:FJ2 -->
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 40px; width: 44px; min-width: 44px; max-width: 44px;"
                                @click="setFormulaBar('A1', 'No')">No</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 84px; width: 116px; min-width: 116px; max-width: 116px;"
                                @click="setFormulaBar('B1', 'Nama')">Nama</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $cycleDates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dIdx => $dayMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $isSunday = (bool) ($dayMeta['is_sunday'] ?? false);
                                    $headerBg = $isSunday ? '#FF0000' : (($dIdx % 2 === 0) ? '#E6B9B8' : '#B6DEE8');
                                    $startColIdx = 3 + ($dIdx * 5);
                                    $cStart = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIdx);
                                ?>
                                <th colspan="5"
                                    style="background-color: <?php echo e($headerBg); ?>;"
                                    class="text-center font-bold"
                                    title="<?php echo e($dayMeta['date'] ?? ''); ?>"
                                    @click="setFormulaBar('<?php echo e($cStart); ?>1', '<?php echo e($dayMeta['label']); ?>')">
                                    <?php echo e($dayMeta['label']); ?>

                                </th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <th colspan="6" style="background-color: #CCC1DA;" class="text-center font-bold"
                                @click="setFormulaBar('FB1', 'T O T A L')">
                                T O T A L
                            </th>
                            <th rowspan="2" style="background-color: #FABF8F;" class="text-center font-bold align-middle min-w-[78px]"
                                @click="setFormulaBar('FH1', 'Grand Total')">
                                Grand Total
                            </th>
                            <th rowspan="2" class="bg-white text-center font-bold align-middle min-w-[68px]"
                                @click="setFormulaBar('FI1', 'Month')">
                                Month
                            </th>
                            <th rowspan="2" class="bg-white text-center font-bold align-middle min-w-[80px]"
                                @click="setFormulaBar('FJ1', 'Total Absen')">
                                Total Absen
                            </th>
                        </tr>
                        <!-- Row 2: Bongkar | Muat | Lembur | Overtime | Absen -->
                        <tr class="sheet-head-2">
                            <th class="sheet-rownum">2</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $cycleDates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dIdx => $dayMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $subBg = ($dIdx % 2 === 0) ? '#E6B9B8' : '#B6DEE8'; ?>
                                <th style="background-color: <?php echo e($subBg); ?>;" class="text-center font-bold min-w-[56px]">Bongkar</th>
                                <th style="background-color: <?php echo e($subBg); ?>;" class="text-center font-bold min-w-[48px]">Muat</th>
                                <th style="background-color: <?php echo e($subBg); ?>;" class="text-center font-bold min-w-[54px]">Lembur</th>
                                <th style="background-color: <?php echo e($subBg); ?>;" class="text-center font-bold min-w-[62px]">Overtime</th>
                                <th style="background-color: <?php echo e($subBg); ?>; color: #FF0000;" class="text-center font-bold min-w-[50px]">Absen</th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[74px]">Bongkar</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[68px]">Muat</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[70px]">Lembur</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[68px]">Overtime</th>
                            <th style="background-color: #CCC1DA; color: #FF0000;" class="text-center font-bold min-w-[72px]">Absen</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[70px]">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($slotOrder = 1; $slotOrder <= $maxAbsensiSlot; $slotOrder++): ?>
                            <?php
                                $att = $attBySlot->get($slotOrder);
                                $excelRow = $slotOrder + 2; // Rows 3..35
                                $isHighlighted = in_array($slotOrder, $highlightedSlots, true);
                                $rowHeadBg = $isHighlighted ? '#E6B9B8' : '#FFFFFF';
                                $rowTotalBg = $isHighlighted ? '#CCC1DA' : '#FFFFFF';
                                $rowGrandBg = $isHighlighted ? '#FABF8F' : '#FFFFFF';
                                $daysMap = $att ? $att->days->keyBy('day_number') : collect();
                                $empName = $att?->employee?->name ?? '';
                                $employeeId = $att?->employee_id;
                            ?>
                            <tr wire:key="abs-slot-<?php echo e($slotOrder); ?>">
                                <th class="sheet-rownum"><?php echo e($excelRow); ?></th>
                                <!-- Col A: No -->
                                <td style="background-color: <?php echo e($rowHeadBg); ?>; left: 40px; width: 44px; min-width: 44px; max-width: 44px;"
                                    class="sheet-freeze text-center font-bold">
                                    <?php echo e($slotOrder); ?>

                                </td>

                                <!-- Col B: Nama (Editable in place!) -->
                                <td style="background-color: <?php echo e($rowHeadBg); ?>; left: 84px; width: 116px; min-width: 116px; max-width: 116px;"
                                    class="sheet-freeze p-0 font-bold">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($empName); ?>"
                                           data-grid="absensi"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="0"
                                           @focus="setFormulaBar('B<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'name', value: \$event.target.value }, 'slot_ops_name_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input font-bold text-left">
                                </td>

                                <!-- Cycle Day Columns (Bongkar, Muat, Lembur, Overtime, Absen) -->
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $cycleDates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dIdx => $dayMeta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $dayNum = (int) $dayMeta['day_number'];
                                        $day = $daysMap->get($dayNum);
                                        $dayBg = $isHighlighted ? (($dIdx % 2 === 0) ? '#E6B9B8' : '#B6DEE8') : '#FFFFFF';
                                        $baseColIdx = 3 + ($dIdx * 5);
                                    ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['bongkar', 'muat', 'lembur', 'overtime', 'absen']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cIdx => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $val = $day?->{$field};
                                            $gridCol = 1 + ($dIdx * 5) + $cIdx;
                                        ?>
                                        <td style="background-color: <?php echo e($dayBg); ?>;" class="p-0">
                                            <input type="number"
                                                   min="0"
                                                   <?php echo e($isLocked ? 'disabled' : ''); ?>

                                                   value="<?php echo e($val !== null ? $val : ''); ?>"
                                                   data-row="<?php echo e($slotOrder); ?>"
                                                   data-col="<?php echo e($gridCol); ?>"
                                                   data-att="<?php echo e($att?->id ?? ''); ?>"
                                                   data-d="<?php echo e($dayNum); ?>"
                                                   data-f="<?php echo e($field); ?>"
                                                   class="ei text-right font-mono <?php echo e($field === 'absen' ? 'text-[#FF0000]' : ''); ?>">
                                        </td>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                                <!-- FB..FG Totals (Formulas) -->
                                <?php
                                    $fbFormula = "=SUM(Bongkar Harian Baris {$excelRow})";
                                    $fgFormula = "=(FB{$excelRow}+FC{$excelRow}+FD{$excelRow}+FE{$excelRow})-FF{$excelRow}";
                                    $fjFormula = "=FI{$excelRow}+[1]Absensi!FK{$excelRow}";
                                ?>
                                <td style="background-color: <?php echo e($rowTotalBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FB<?php echo e($excelRow); ?>', '<?php echo e($fbFormula); ?> (<?php echo e($att?->total_bongkar ?? 'kosong'); ?>)')">
                                    <?php echo e($att && $att->total_bongkar !== null ? number_format($att->total_bongkar, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($rowTotalBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FC<?php echo e($excelRow); ?>', '=SUM(Muat Harian Baris <?php echo e($excelRow); ?>)')">
                                    <?php echo e($att && $att->total_muat !== null ? number_format($att->total_muat, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($rowTotalBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FD<?php echo e($excelRow); ?>', '=SUM(Lembur Harian Baris <?php echo e($excelRow); ?>)')">
                                    <?php echo e($att && $att->total_lembur !== null ? number_format($att->total_lembur, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($rowTotalBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FE<?php echo e($excelRow); ?>', '=SUM(Overtime Harian Baris <?php echo e($excelRow); ?>)')">
                                    <?php echo e($att && $att->total_overtime !== null ? number_format($att->total_overtime, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($rowTotalBg); ?>; color: #FF0000;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FF<?php echo e($excelRow); ?>', '=SUM(Absen Harian Baris <?php echo e($excelRow); ?>)')">
                                    <?php echo e($att && $att->total_absen !== null ? number_format($att->total_absen, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($rowTotalBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FG<?php echo e($excelRow); ?>', '<?php echo e($fgFormula); ?>')">
                                    <?php echo e($att && $att->net_productivity !== null ? number_format($att->net_productivity, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- FH: Grand Total -->
                                <td style="background-color: <?php echo e($rowGrandBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FH<?php echo e($excelRow); ?>', 'Grand Total Periode')">
                                    <?php echo e($att && $att->net_productivity !== null ? number_format($att->net_productivity, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- FI: Month (Prior accumulated absen input) -->
                                <td class="bg-white p-0">
                                    <input type="number"
                                           min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($att && $att->previous_accumulated_absen !== null ? $att->previous_accumulated_absen : ''); ?>"
                                           data-grid="absensi"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="<?php echo e(1 + (count($cycleDates) * 5)); ?>"
                                           @focus="setFormulaBar('FI<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($att
                                                ? "queueChange({ type: 'absensi_prior', attendance_id: {$att->id}, value: \$event.target.value }, 'abs_prior_{$att->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'absensi_prior', value: \$event.target.value }, 'sops_prior_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center font-mono">
                                </td>

                                <!-- FJ: Total Absen (=FI + prior_fk) -->
                                <td class="bg-white excel-cell-formula font-bold text-center font-mono"
                                    @click="setFormulaBar('FJ<?php echo e($excelRow); ?>', '<?php echo e($fjFormula); ?>')">
                                    <?php echo e($att && $att->grand_total_absen !== null ? number_format($att->grand_total_absen, 0, ',', '.') : ''); ?>

                                </td>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                    <tfoot>
                        <?php $totExcelRow = $maxAbsensiSlot + 3; ?>
                        <tr class="bg-white font-bold" style="font-size: 13px;">
                            <th class="sheet-rownum"><?php echo e($totExcelRow); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($dc = 0; $dc < count($cycleDates) * 5; $dc++): ?>
                                <td class="excel-grid-blank"></td>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FB<?php echo e($totExcelRow); ?>', '=SUM(FB3:FB<?php echo e($totExcelRow - 1); ?>)')">
                                <?php echo e($sum['FB27_total_bongkar'] !== null ? number_format($sum['FB27_total_bongkar'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FC<?php echo e($totExcelRow); ?>', '=SUM(FC3:FC<?php echo e($totExcelRow - 1); ?>)')">
                                <?php echo e($sum['FC27_total_muat'] !== null ? number_format($sum['FC27_total_muat'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FD<?php echo e($totExcelRow); ?>', '=SUM(FD3:FD<?php echo e($totExcelRow - 1); ?>)')">
                                <?php echo e($sum['FD27_total_lembur'] !== null ? number_format($sum['FD27_total_lembur'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FE<?php echo e($totExcelRow); ?>', '=SUM(FE3:FE<?php echo e($totExcelRow - 1); ?>)')">
                                <?php echo e($sum['FE27_total_overtime'] !== null ? number_format($sum['FE27_total_overtime'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td style="color: #FF0000;" class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FF<?php echo e($totExcelRow); ?>', '=SUM(FF3:FF<?php echo e($totExcelRow - 1); ?>)')">
                                <?php echo e($sum['FF27_total_absen'] !== null ? number_format($sum['FF27_total_absen'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FG<?php echo e($totExcelRow); ?>', '=SUM(FG3:FG<?php echo e($totExcelRow - 1); ?>)')">
                                <?php echo e($sum['FG27_total_net_productivity'] !== null ? number_format($sum['FG27_total_net_productivity'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="excel-grid-blank"></td>
                            <td class="excel-grid-blank"></td>
                            <td class="excel-grid-blank"></td>
                        </tr>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($blankRow = $totExcelRow + 1; $blankRow <= max(44, $totExcelRow + 4); $blankRow++): ?>
                            <tr>
                                <th class="sheet-rownum"><?php echo e($blankRow); ?></th>
                                <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                                <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($cBlank = 3; $cBlank <= $absColCount; $cBlank++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tfoot>
                </table>
            </div>

        <?php elseif($activeTab === 'borongan'): ?>
            <!-- ===================== SHEET 2: BORONGAN (1:1 EXCEL) ===================== -->
            <?php
                $summariesByWorker = $boronganData['summaries']->keyBy('worker_name');
                $recon = $boronganData['reconciliation'];
                $workerPalette = [
                    'B Har' => '#C3D69B',
                    'B Katri' => '#FABF8F',
                    'Tika' => '#93CEDD',
                ];
                $borBaseColCount = 2 + (count($boronganWorkers) * 5) + 5 + ($isLocked ? 0 : 1);
                $borTotalColCount = max(26, $borBaseColCount);
                $borExtraCols = $borTotalColCount - $borBaseColCount;
            ?>

            <div class="excel-sheet-wrap flex-1 rounded-lg shadow-xs"
                 @focusin="handleCollabFocusIn($event)"
                 @focusout="handleCollabFocusOut($event)">
                <table class="excel-table">
                    <colgroup>
                        <col style="width: 40px; min-width: 40px; max-width: 40px;">
                        <col style="width: 82px; min-width: 82px; max-width: 82px;">
                        <col style="width: 82px; min-width: 82px; max-width: 82px;">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <col style="width: 72px;"><col style="width: 72px;"><col style="width: 88px;"><col style="width: 72px;"><col style="width: 58px;">
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <col style="width: 72px;"><col style="width: 56px;"><col style="width: 72px;"><col style="width: 56px;"><col style="width: 92px;">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isLocked): ?><col style="width: 36px;"><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $borExtraCols; $ec++): ?>
                            <col style="width: 96px;">
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </colgroup>
                    <thead>
                        <?php echo $__env->make('livewire.partials.sheet-column-letters', [
                            'columnCount' => $borTotalColCount,
                            'freezeLefts' => [1 => 40, 2 => 122],
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <!-- Row 1: C1 (Red), D1 (Yellow Rate 1650), E1 (Green) -->
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th class="sheet-freeze bg-white excel-grid-blank" style="left: 40px; width: 82px; min-width: 82px; max-width: 82px;"></th>
                            <th class="sheet-freeze bg-white excel-grid-blank" style="left: 122px; width: 82px; min-width: 82px; max-width: 82px;"></th>
                            <th style="background-color: #FF0000;" class="text-center font-bold"></th>
                            <th style="background-color: #FFFF00;" class="p-0 text-center font-bold">
                                <input type="number" step="1" min="0"
                                       <?php echo e($isLocked ? 'disabled' : ''); ?>

                                       value="<?php echo e((float) $boronganData['trimming_rate_per_kg']); ?>"
                                       @focus="setFormulaBar('D1', $event.target.value)"
                                       @input="queueChange({ type: 'period_config', field: 'trimming_rate_per_kg', value: $event.target.value }, 'cfg_trim_rate')"
                                       class="excel-cell-input text-center font-bold font-mono">
                            </th>
                            <th style="background-color: #92D050;" class="text-center font-bold"></th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($r1c = 6; $r1c <= $borTotalColCount; $r1c++): ?>
                                <th class="bg-white excel-grid-blank"></th>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                        <!-- Row 2: Tanggal | Raw Mtrl | B Har | B Katri | Tika | Total Fillet -->
                        <tr class="sheet-head-2">
                            <th class="sheet-rownum">2</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 40px; width: 82px; min-width: 82px; max-width: 82px;">Tanggal</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 122px; width: 82px; min-width: 82px; max-width: 82px;">Raw Mtrl</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wIdx => $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $wBg = $workerPalette[$wName] ?? (($wIdx % 2 === 0) ? '#C3D69B' : '#93CEDD'); ?>
                                <th colspan="5" style="background-color: <?php echo e($wBg); ?>;" class="text-center font-bold">
                                    <?php echo e($wName); ?>

                                </th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <th colspan="4" class="bg-white text-center font-bold">Total Fillet</th>
                            <th rowspan="2" class="bg-white text-center font-bold align-middle">Total Rp</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isLocked): ?>
                                <th rowspan="2" class="bg-white text-center font-bold align-middle"></th>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $borExtraCols; $ec++): ?>
                                <th rowspan="2" class="excel-grid-blank"></th>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                        <!-- Row 3: Rm | Hasil | Rp | Average | % ... Bahan | % | Hasil | % -->
                        <tr class="sheet-head-3">
                            <th class="sheet-rownum">3</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wIdx => $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $wBg = $workerPalette[$wName] ?? (($wIdx % 2 === 0) ? '#C3D69B' : '#93CEDD'); ?>
                                <th style="background-color: <?php echo e($wBg); ?>;" class="text-center font-bold">Rm</th>
                                <th style="background-color: <?php echo e($wBg); ?>;" class="text-center font-bold">Hasil</th>
                                <th style="background-color: <?php echo e($wBg); ?>;" class="text-center font-bold">Rp</th>
                                <th style="background-color: <?php echo e($wBg); ?>;" class="text-center font-bold">Average</th>
                                <th style="background-color: <?php echo e($wBg); ?>;" class="text-center font-bold">%</th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <th class="bg-white text-center font-bold">Bahan</th>
                            <th class="bg-white text-center font-bold">%</th>
                            <th class="bg-white text-center font-bold">Hasil</th>
                            <th class="bg-white text-center font-bold">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($slotOrder = 1; $slotOrder <= $maxBoronganSlot; $slotOrder++): ?>
                            <?php
                                $batch = $batchesBySlot[$slotOrder] ?? null;
                                $itemsByWorker = $batch ? $batch->items->keyBy('worker_name') : collect();
                                $excelRow = $slotOrder + 3; // Rows 4..35
                            ?>
                            <tr wire:key="bor-slot-<?php echo e($slotOrder); ?>">
                                <th class="sheet-rownum"><?php echo e($excelRow); ?></th>
                                <!-- A: Tanggal -->
                                <td class="sheet-freeze bg-white p-0" style="left: 40px; width: 82px; min-width: 82px; max-width: 82px;">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($batch?->date_label ?? ''); ?>"
                                           data-grid="borongan"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="0"
                                           @focus="setFormulaBar('A<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($batch
                                                ? "queueChange({ type: 'borongan_batch', batch_id: {$batch->id}, field: 'date_label', value: \$event.target.value }, 'bb_lbl_{$batch->id}')"
                                                : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, field: 'date_label', value: \$event.target.value }, 'bs_lbl_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center">
                                </td>

                                <!-- B: Raw Mtrl -->
                                <td class="sheet-freeze bg-white p-0" style="left: 122px; width: 82px; min-width: 82px; max-width: 82px;">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($batch && $batch->raw_material_kg !== null ? (float) $batch->raw_material_kg : ''); ?>"
                                           data-grid="borongan"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="1"
                                           @focus="setFormulaBar('B<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($batch
                                                ? "queueChange({ type: 'borongan_batch', batch_id: {$batch->id}, field: 'raw_material_kg', value: \$event.target.value }, 'bb_rm_{$batch->id}')"
                                                : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, field: 'raw_material_kg', value: \$event.target.value }, 'bs_rm_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- Worker Blocks (Rm | Hasil | Rp | Average | %) -->
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wIdx => $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $wBg = $workerPalette[$wName] ?? (($wIdx % 2 === 0) ? '#C3D69B' : '#93CEDD');
                                        $item = $itemsByWorker->get($wName);
                                        $colRmGrid = 2 + ($wIdx * 2);
                                        $colHsGrid = $colRmGrid + 1;
                                        $baseLetterIdx = 3 + ($wIdx * 5);
                                        $cRm = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseLetterIdx);
                                        $cHs = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseLetterIdx + 1);
                                        $cRp = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseLetterIdx + 2);
                                        $cAv = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseLetterIdx + 3);
                                        $cPct = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseLetterIdx + 4);
                                    ?>
                                    <td style="background-color: <?php echo e($wBg); ?>;" class="p-0">
                                        <input type="number" step="0.01" min="0"
                                               <?php echo e($isLocked ? 'disabled' : ''); ?>

                                               value="<?php echo e($item && $item->raw_material_kg !== null ? (float) $item->raw_material_kg : ''); ?>"
                                               data-grid="borongan"
                                               data-row="<?php echo e($slotOrder); ?>"
                                               data-col="<?php echo e($colRmGrid); ?>"
                                               @focus="setFormulaBar('<?php echo e($cRm . $excelRow); ?>', $event.target.value)"
                                               @input="<?php echo e($batch
                                                    ? "queueChange({ type: 'borongan_item', batch_id: {$batch->id}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'raw_material_kg', value: \$event.target.value }, 'bi_rm_{$batch->id}_" . md5($wName) . "')"
                                                    : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'item_raw_material_kg', value: \$event.target.value }, 'bs_irm_{$slotOrder}_" . md5($wName) . "')"); ?>"
                                               @keydown="handleGridKey($event)"
                                               class="excel-cell-input text-right font-mono">
                                    </td>
                                    <td style="background-color: <?php echo e($wBg); ?>;" class="p-0">
                                        <input type="number" step="0.01" min="0"
                                               <?php echo e($isLocked ? 'disabled' : ''); ?>

                                               value="<?php echo e($item && $item->fillet_yield_kg !== null ? (float) $item->fillet_yield_kg : ''); ?>"
                                               data-grid="borongan"
                                               data-row="<?php echo e($slotOrder); ?>"
                                               data-col="<?php echo e($colHsGrid); ?>"
                                               @focus="setFormulaBar('<?php echo e($cHs . $excelRow); ?>', $event.target.value)"
                                               @input="<?php echo e($batch
                                                    ? "queueChange({ type: 'borongan_item', batch_id: {$batch->id}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'fillet_yield_kg', value: \$event.target.value }, 'bi_hs_{$batch->id}_" . md5($wName) . "')"
                                                    : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'item_fillet_yield_kg', value: \$event.target.value }, 'bs_ihs_{$slotOrder}_" . md5($wName) . "')"); ?>"
                                               @keydown="handleGridKey($event)"
                                               class="excel-cell-input text-right font-mono">
                                    </td>
                                    <td style="background-color: <?php echo e($wBg); ?>;" class="excel-cell-formula text-right font-mono"
                                        @click="setFormulaBar('<?php echo e($cRp . $excelRow); ?>', '=<?php echo e($cHs . $excelRow); ?>*D$1')">
                                        <?php echo e($item && $item->wage_rupiah !== null ? number_format((float) $item->wage_rupiah, 0, ',', '.') : ''); ?>

                                    </td>
                                    <td style="background-color: <?php echo e($wBg); ?>;" class="excel-cell-formula text-right font-mono"
                                        @click="setFormulaBar('<?php echo e($cAv . $excelRow); ?>', '')">
                                    </td>
                                    <td style="background-color: <?php echo e($wBg); ?>;" class="excel-cell-formula text-right font-mono"
                                        @click="setFormulaBar('<?php echo e($cPct . $excelRow); ?>', '=<?php echo e($cHs . $excelRow); ?>/<?php echo e($cRm . $excelRow); ?>%')">
                                        <?php echo e($item && $item->yield_percentage !== null ? number_format((float) $item->yield_percentage, 1, ',', '.') : ''); ?>

                                    </td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                                <!-- R..V Total Fillet Columns -->
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('R<?php echo e($excelRow); ?>', '=C<?php echo e($excelRow); ?>+H<?php echo e($excelRow); ?>+M<?php echo e($excelRow); ?>')">
                                    <?php echo e($batch && $batch->total_assigned_bahan_kg !== null ? number_format((float) $batch->total_assigned_bahan_kg, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('S<?php echo e($excelRow); ?>', '=R<?php echo e($excelRow); ?>/B<?php echo e($excelRow); ?>%')">
                                    <?php echo e($batch && $batch->assigned_percentage !== null ? number_format((float) $batch->assigned_percentage, 1, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('T<?php echo e($excelRow); ?>', '=D<?php echo e($excelRow); ?>+I<?php echo e($excelRow); ?>+N<?php echo e($excelRow); ?>')">
                                    <?php echo e($batch && $batch->total_yield_hasil_kg !== null ? number_format((float) $batch->total_yield_hasil_kg, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('U<?php echo e($excelRow); ?>', '=T<?php echo e($excelRow); ?>/B<?php echo e($excelRow); ?>%')">
                                    <?php echo e($batch && $batch->yield_percentage !== null ? number_format((float) $batch->yield_percentage, 1, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono font-bold"
                                    @click="setFormulaBar('V<?php echo e($excelRow); ?>', '=D$1*T<?php echo e($excelRow); ?>')">
                                    <?php echo e($batch && $batch->total_rupiah !== null ? number_format((float) $batch->total_rupiah, 0, ',', '.') : ''); ?>

                                </td>

                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isLocked): ?>
                                    <td class="bg-white text-center p-0">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($batch): ?>
                                            <button type="button"
                                                    wire:click="deleteBoronganBatch(<?php echo e($batch->id); ?>)"
                                                    wire:confirm="Hapus batch tanggal '<?php echo e($batch->date_label); ?>'?"
                                                    class="text-rose-500 hover:text-rose-700 font-bold text-xs px-1"
                                                    title="Hapus baris">&times;</button>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $borExtraCols; $ec++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>

                    <!-- Reconciliation Footer Rows matching Excel Rows 17..21 -->
                    <?php
                        $r17 = $maxBoronganSlot + 4;
                        $r18 = $r17 + 1;
                        $r19 = $r17 + 2;
                        $r20 = $r17 + 3;
                        $r21 = $r17 + 4;
                    ?>
                    <tfoot>
                        <!-- Total -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum"><?php echo e($r17); ?></th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">Total</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wIdx => $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $s = $summariesByWorker->get($wName);
                                    $wBg = $workerPalette[$wName] ?? '#FFFFFF';
                                    $baseIdx = 3 + ($wIdx * 5);
                                    $cRm = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseIdx);
                                    $cHs = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseIdx + 1);
                                    $cRp = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseIdx + 2);
                                ?>
                                <td class="bg-white text-right font-mono"
                                    @click="setFormulaBar('<?php echo e($cRm . $r17); ?>', '=SUM(<?php echo e($cRm); ?>4:<?php echo e($cRm . ($r17 - 1)); ?>)')">
                                    <?php echo e($s && $s->total_rm_kg !== null ? number_format((float) $s->total_rm_kg, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white text-right font-mono"
                                    @click="setFormulaBar('<?php echo e($cHs . $r17); ?>', '=SUM(<?php echo e($cHs); ?>4:<?php echo e($cHs . ($r17 - 1)); ?>)')">
                                    <?php echo e($s && $s->total_hasil_kg !== null ? number_format((float) $s->total_hasil_kg, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white text-right font-mono"
                                    @click="setFormulaBar('<?php echo e($cRp . $r17); ?>', '=SUM(<?php echo e($cRp); ?>4:<?php echo e($cRp . ($r17 - 1)); ?>)')">
                                    <?php echo e($s && $s->total_gross_wage !== null ? number_format((float) $s->total_gross_wage, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white"></td>
                                <td style="background-color: <?php echo e($wBg); ?>;" class="text-right font-mono font-normal">
                                    <?php echo e($s && $s->average_yield_percentage !== null ? number_format((float) $s->average_yield_percentage, 1, ',', '.') : ''); ?>

                                </td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 4; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td class="bg-white text-center font-mono border-t border-black"
                                @click="setFormulaBar('V<?php echo e($r17); ?>', '=SUM(V4:V<?php echo e($r17 - 1); ?>)')">
                                <?php echo e($recon['V17_total_gross_rupiah'] !== null ? number_format((float) $recon['V17_total_gross_rupiah'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isLocked): ?><td class="excel-grid-blank"></td><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $borExtraCols; $ec++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- Pendingan (Editable) -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum"><?php echo e($r18); ?></th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">Pendingan</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wIdx => $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $s = $summariesByWorker->get($wName); ?>
                                <td></td>
                                <td></td>
                                <td class="p-0 bg-white">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($s && $s->pending_wage !== null ? (float) $s->pending_wage : ''); ?>"
                                           @input="queueChange({ type: 'borongan_reconciliation', worker_name: <?php echo \Illuminate\Support\Js::from($wName)->toHtml() ?>, field: 'pending_wage', value: $event.target.value }, 'br_pend_<?php echo e(md5($wName)); ?>')"
                                           class="excel-cell-input text-right font-mono font-bold">
                                </td>
                                <td></td>
                                <td></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 5 + ($isLocked ? 0 : 1) + $borExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- TOTAL -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum"><?php echo e($r19); ?></th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">TOTAL</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $s = $summariesByWorker->get($wName); ?>
                                <td></td>
                                <td></td>
                                <td class="text-right font-mono">
                                    <?php echo e($s && $s->total_payable_wage !== null ? number_format((float) $s->total_payable_wage, 0, ',', '.') : ''); ?>

                                </td>
                                <td></td>
                                <td></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('R<?php echo e($r19); ?>', '=(E<?php echo e($r19); ?>+J<?php echo e($r19); ?>+O<?php echo e($r19); ?>)/<?php echo e(count($boronganWorkers)); ?>')">
                                <?php echo e($recon['R19_average_worker_payable'] !== null ? number_format((float) $recon['R19_average_worker_payable'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 4 + ($isLocked ? 0 : 1) + $borExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- Paid (#D99694 salmon/rose entire A..Q row!) -->
                        <tr class="font-bold" style="height: 25px;">
                            <th class="sheet-rownum"><?php echo e($r20); ?></th>
                            <td style="background-color: #D99694; font-size: 15px; left: 40px;" class="sheet-freeze text-left align-middle">Paid</td>
                            <td style="background-color: #D99694; left: 122px;" class="sheet-freeze"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $s = $summariesByWorker->get($wName); ?>
                                <td colspan="2" style="background-color: #D99694;" class="p-0 text-center">
                                    <select <?php echo e($isLocked ? 'disabled' : ''); ?>

                                            @change="queueChange({ type: 'borongan_reconciliation', worker_name: <?php echo \Illuminate\Support\Js::from($wName)->toHtml() ?>, field: 'payment_status', value: $event.target.value }, 'br_stat_<?php echo e(md5($wName)); ?>', true)"
                                            class="bg-white/80 text-[10px] font-bold rounded px-1 py-0.5 border border-black/30">
                                        <option value="unpaid" <?php echo e(($s?->payment_status ?? 'unpaid') === 'unpaid' ? 'selected' : ''); ?>>Belum</option>
                                        <option value="partial" <?php echo e(($s?->payment_status ?? '') === 'partial' ? 'selected' : ''); ?>>Sebagian</option>
                                        <option value="paid" <?php echo e(($s?->payment_status ?? '') === 'paid' ? 'selected' : ''); ?>>Lunas</option>
                                    </select>
                                </td>
                                <td style="background-color: #D99694; font-size: 13px;" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($s && $s->paid_wage !== null ? (float) $s->paid_wage : ''); ?>"
                                           @input="queueChange({ type: 'borongan_reconciliation', worker_name: <?php echo \Illuminate\Support\Js::from($wName)->toHtml() ?>, field: 'paid_wage', value: $event.target.value }, 'br_paid_<?php echo e(md5($wName)); ?>')"
                                           class="excel-cell-input text-right font-mono font-bold">
                                </td>
                                <td style="background-color: #D99694;"></td>
                                <td style="background-color: #D99694;"></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 4; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td class="bg-white text-center font-mono font-bold"
                                @click="setFormulaBar('V<?php echo e($r20); ?>', '=E<?php echo e($r20); ?>+J<?php echo e($r20); ?>+O<?php echo e($r20); ?>')">
                                <?php echo e($recon['V20_total_paid_wage'] !== null ? number_format((float) $recon['V20_total_paid_wage'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$isLocked): ?><td class="excel-grid-blank"></td><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $borExtraCols; $ec++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- Selisih -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum"><?php echo e($r21); ?></th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">Selisih</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $boronganWorkers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $s = $summariesByWorker->get($wName); ?>
                                <td></td>
                                <td></td>
                                <td class="text-right font-mono">
                                    <?php echo e($s && $s->difference_wage !== null ? number_format((float) $s->difference_wage, 0, ',', '.') : ''); ?>

                                </td>
                                <td></td>
                                <td></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 5 + ($isLocked ? 0 : 1) + $borExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($blankRow = $r21 + 1; $blankRow <= max(44, $r21 + 4); $blankRow++): ?>
                            <tr>
                                <th class="sheet-rownum"><?php echo e($blankRow); ?></th>
                                <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                                <td class="sheet-freeze excel-grid-blank" style="left: 122px;"></td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($cBlank = 3; $cBlank <= $borTotalColCount; $cBlank++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tfoot>
                </table>
            </div>

        <?php elseif($activeTab === 'payroll'): ?>
            <!-- ===================== SHEET 3: PAYROLL (1:1 EXCEL) ===================== -->
            <?php
                $totals = $payrollData['totals'];
                $regTotals = $totals['regular_totals'];
                $calDays = max(1, (int) $payrollData['calendar_days']);
                $workDays = max(1, (int) $payrollData['work_days']);
                $dailyFactor = (float) ($payrollData['daily_allowance_constant'] ?? 250000);
                $boronganByLower = $payrollData['borongan_summaries']->keyBy(fn ($item) => strtolower($item->worker_name));

                // Exact Excel color sets from Payroll.xlsx rows 6..29
                $greenRows = [1, 12]; // Dewo, Agus
                $peachRows = [2, 3, 4, 5, 15, 16, 19]; // Rehan, Kevin, Chandra, Vico, Yohanes, Nanda, Rahmadi
                $payrollTotalCols = 26; // A..Z full grid
                $payrollExtraCols = $payrollTotalCols - 20;
            ?>

            <div class="excel-sheet-wrap flex-1 rounded-lg shadow-xs"
                 @focusin="handleCollabFocusIn($event)"
                 @focusout="handleCollabFocusOut($event)">
                <table class="excel-table">
                    <colgroup>
                        <col style="width: 40px; min-width: 40px; max-width: 40px;">
                        <col style="width: 44px; min-width: 44px; max-width: 44px;">
                        <col style="width: 116px; min-width: 116px; max-width: 116px;">
                        <col style="width: 112px; min-width: 112px; max-width: 112px;">
                        <col style="width: 94px;"><col style="width: 90px;"><col style="width: 90px;"><col style="width: 90px;"><col style="width: 90px;"><col style="width: 94px;">
                        <col style="width: 112px;"><col style="width: 74px;">
                        <col style="width: 94px;"><col style="width: 94px;"><col style="width: 94px;"><col style="width: 76px;">
                        <col style="width: 105px;"><col style="width: 105px;"><col style="width: 90px;"><col style="width: 90px;"><col style="width: 106px;">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $payrollExtraCols; $ec++): ?>
                            <col style="width: 96px;">
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </colgroup>
                    <thead>
                        <?php echo $__env->make('livewire.partials.sheet-column-letters', [
                            'columnCount' => $payrollTotalCols,
                            'freezeLefts' => [1 => 40, 2 => 84, 3 => 200],
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <!-- Row 1: Exact headers A1..K1, blank L1..S1 matching Excel, T1 Status, U..Z blank grid -->
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th class="sheet-freeze bg-white text-center font-bold" style="left: 40px; width: 44px; min-width: 44px; max-width: 44px;">N0</th>
                            <th class="sheet-freeze bg-white text-center font-bold" style="left: 84px; width: 116px; min-width: 116px; max-width: 116px;">Nama</th>
                            <th class="sheet-freeze bg-white text-center font-bold" style="left: 200px; width: 112px; min-width: 112px; max-width: 112px;">Salary</th>
                            <th class="bg-white text-center font-bold">Bonus</th>
                            <th class="bg-white text-center font-bold">Bongkar</th>
                            <th class="bg-white text-center font-bold">Muat</th>
                            <th class="bg-white text-center font-bold">Lembur</th>
                            <th class="bg-white text-center font-bold">Overtime</th>
                            <th style="color: #FF0000;" class="bg-white text-center font-bold">Absensi</th>
                            <th class="bg-white text-center font-bold">Total</th>
                            <th class="bg-white text-center font-bold">Month</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="L: C/<?php echo e($calDays); ?> (atau J+500rb untuk Staf)">L</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="M: J/<?php echo e($calDays); ?>">M</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="N: (J+<?php echo e(number_format($dailyFactor,0,',','.')); ?>)/<?php echo e($calDays); ?>">N</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="O: Catatan Absensi">O</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="P: Gaji Acuan">P</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="Q: Selisih (C-P)">Q</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="R: C/<?php echo e($workDays); ?>">R</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="S: J/<?php echo e($workDays); ?>">S</th>
                            <th class="bg-white text-center font-bold">Status</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $payrollExtraCols; $ec++): ?>
                                <th class="excel-grid-blank"></th>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- TOP STAF SECTION: Excel Rows 2..5 (Slots 1..4) -->
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($stafSlot = 1; $stafSlot <= $maxStafSlot; $stafSlot++): ?>
                            <?php
                                $rec = $stafRecordsBySlot->get($stafSlot);
                                $excelRow = $stafSlot + 1; // Rows 2..5
                                $empName = $rec?->employee?->name ?? '';
                                $employeeId = $rec?->employee_id;
                                $gridRow = $stafSlot; // grid row 1..4
                            ?>
                            <tr wire:key="pay-staf-<?php echo e($stafSlot); ?>">
                                <th class="sheet-rownum"><?php echo e($excelRow); ?></th>
                                <!-- A: No -->
                                <td class="sheet-freeze bg-white text-center" style="left: 40px; width: 44px; min-width: 44px; max-width: 44px;"><?php echo e($stafSlot); ?></td>
                                <!-- B: Nama -->
                                <td class="sheet-freeze bg-white p-0" style="left: 84px; width: 116px; min-width: 116px; max-width: 116px;">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($empName); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="0"
                                           @focus="setFormulaBar('B<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'name', value: \$event.target.value }, 'sstf_name_{$stafSlot}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input">
                                </td>
                                <!-- C: Salary -->
                                <td class="sheet-freeze bg-white p-0" style="left: 200px; width: 112px; min-width: 112px; max-width: 112px;">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec && $rec->base_salary !== null ? (float) $rec->base_salary : ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="1"
                                           @focus="setFormulaBar('C<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'base_salary', value: \$event.target.value }, 'pr_sal_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'base_salary', value: \$event.target.value }, 'sstf_sal_{$stafSlot}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>
                                <!-- D: Bonus -->
                                <td class="bg-white p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec && $rec->bonus !== null ? (float) $rec->bonus : ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="2"
                                           @focus="setFormulaBar('D<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'bonus', value: \$event.target.value }, 'pr_bon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'bonus', value: \$event.target.value }, 'sstf_bon_{$stafSlot}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>
                                <!-- E..I: Bongkar, Muat, Lembur, Overtime, Absensi -->
                                <td class="bg-white text-right font-mono"><?php echo e($rec && $rec->duty_bongkar !== null ? number_format((float) $rec->duty_bongkar, 0, ',', '.') : ''); ?></td>
                                <td class="bg-white text-right font-mono"><?php echo e($rec && $rec->duty_muat !== null ? number_format((float) $rec->duty_muat, 0, ',', '.') : ''); ?></td>
                                <td class="bg-white text-right font-mono"><?php echo e($rec && $rec->duty_lembur !== null ? number_format((float) $rec->duty_lembur, 0, ',', '.') : ''); ?></td>
                                <td class="bg-white text-right font-mono"><?php echo e($rec && $rec->duty_overtime !== null ? number_format((float) $rec->duty_overtime, 0, ',', '.') : ''); ?></td>
                                <td class="bg-white text-right font-mono text-[#FF0000]"><?php echo e($rec && $rec->absence_deduction !== null ? number_format((float) $rec->absence_deduction, 0, ',', '.') : ''); ?></td>
                                <!-- J: Total =((SUM(C:H)-I)) -->
                                <td class="bg-white excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('J<?php echo e($excelRow); ?>', '=((SUM(C<?php echo e($excelRow); ?>:H<?php echo e($excelRow); ?>)-I<?php echo e($excelRow); ?>))')">
                                    <?php echo e($rec && $rec->net_salary !== null ? number_format((float) $rec->net_salary, 0, ',', '.') : ''); ?>

                                </td>
                                <!-- K: Month -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec?->month_note ?? ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="3"
                                           @focus="setFormulaBar('K<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'month_note', value: \$event.target.value }, 'pr_mon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'month_note', value: \$event.target.value }, 'sstf_mon_{$stafSlot}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center">
                                </td>
                                <!-- L: Staff +300000+200000 on rows 2..3 -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('L<?php echo e($excelRow); ?>', '=J<?php echo e($excelRow); ?>+300000+200000')">
                                    <?php echo e($rec && $rec->staff_total_salary !== null ? number_format((float) $rec->staff_total_salary, 0, ',', '.') : ''); ?>

                                </td>
                                <!-- M, N -->
                                <td class="bg-white text-right font-mono"></td>
                                <td class="bg-white text-right font-mono"></td>
                                <!-- O: Note (Excel O5 holds label "Absensi") -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec?->absensi_note ?? ($excelRow === 5 ? 'Absensi' : '')); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="4"
                                           @focus="setFormulaBar('O<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'absensi_note', value: \$event.target.value }, 'pr_onote_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'absensi_note', value: \$event.target.value }, 'sstf_onote_{$stafSlot}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center <?php echo e($excelRow === 5 ? 'font-bold' : ''); ?>">
                                </td>
                                <!-- P: Reference Salary (Excel P2 is #CCC1DA lavender) -->
                                <td style="background-color: <?php echo e($excelRow === 2 ? '#CCC1DA' : '#FFFFFF'); ?>;" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec && $rec->reference_base_salary !== null ? (float) $rec->reference_base_salary : ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="5"
                                           @focus="setFormulaBar('P<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'reference_base_salary', value: \$event.target.value }, 'pr_ref_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'reference_base_salary', value: \$event.target.value }, 'sstf_ref_{$stafSlot}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>
                                <!-- Q: =C-P -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('Q<?php echo e($excelRow); ?>', '=C<?php echo e($excelRow); ?>-P<?php echo e($excelRow); ?>')">
                                    <?php echo e($rec && $rec->salary_variance !== null ? number_format((float) $rec->salary_variance, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white"></td>
                                <td class="bg-white"></td>
                                <!-- T: Payment Status -->
                                <td class="bg-white p-0 text-center">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($rec): ?>
                                        <select <?php echo e($isLocked ? 'disabled' : ''); ?>

                                                @change="queueChange({ type: 'payroll_record', record_id: <?php echo e($rec->id); ?>, field: 'payment_status', value: $event.target.value }, 'pr_pay_<?php echo e($rec->id); ?>', true)"
                                                class="text-[11px] font-bold px-1 py-0.5 rounded <?php echo e($rec->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($rec->payment_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600')); ?>">
                                            <option value="unpaid" <?php echo e($rec->payment_status === 'unpaid' ? 'selected' : ''); ?>>Belum</option>
                                            <option value="pending" <?php echo e($rec->payment_status === 'pending' ? 'selected' : ''); ?>>Pending</option>
                                            <option value="paid" <?php echo e($rec->payment_status === 'paid' ? 'selected' : ''); ?>>Lunas</option>
                                        </select>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $payrollExtraCols; $ec++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <!-- MAIN OPERATIONAL SECTION: Rows 6..40 (Slots 1..35) -->
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($slotOrder = 1; $slotOrder <= $maxPayrollOpsSlot; $slotOrder++): ?>
                            <?php
                                $rec = $opsRecordsBySlot->get($slotOrder);
                                $excelRow = $slotOrder + 5; // Rows 6..40
                                $gridRow = $maxStafSlot + $slotOrder;
                                $empName = $rec?->employee?->name ?? '';
                                $employeeId = $rec?->employee_id;

                                // Exact B/C/P row colors from Payroll.xlsx
                                if (in_array($slotOrder, $greenRows, true)) {
                                    $bcpBg = '#D7E4BD';
                                } elseif (in_array($slotOrder, $peachRows, true)) {
                                    $bcpBg = '#FCD5B6';
                                } else {
                                    $bcpBg = '#E6B9B8';
                                }
                                $mainBg = '#E6B9B8';
                            ?>
                            <tr wire:key="pay-ops-<?php echo e($slotOrder); ?>">
                                <th class="sheet-rownum"><?php echo e($excelRow); ?></th>
                                <!-- A: No (1..35) -->
                                <td style="background-color: <?php echo e($mainBg); ?>; left: 40px; width: 44px; min-width: 44px; max-width: 44px;" class="sheet-freeze text-center font-bold">
                                    <?php echo e($slotOrder); ?>

                                </td>

                                <!-- B: Nama (=Absensi!B{r}, editable!) -->
                                <td style="background-color: <?php echo e($bcpBg); ?>; left: 84px; width: 116px; min-width: 116px; max-width: 116px;" class="sheet-freeze p-0 font-bold">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($empName); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="0"
                                           @focus="setFormulaBar('B<?php echo e($excelRow); ?>', '=Absensi!B<?php echo e($slotOrder + 2); ?> (<?php echo e($empName ?: 'kosong'); ?>)')"
                                           @input="<?php echo e($employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'name', value: \$event.target.value }, 'slot_ops_name_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input font-bold">
                                </td>

                                <!-- C: Salary -->
                                <td style="background-color: <?php echo e($bcpBg); ?>; left: 200px; width: 112px; min-width: 112px; max-width: 112px;" class="sheet-freeze p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec && $rec->base_salary !== null ? (float) $rec->base_salary : ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="1"
                                           @focus="setFormulaBar('C<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'base_salary', value: \$event.target.value }, 'pr_sal_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_base_salary', value: \$event.target.value }, 'sops_sal_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- D: Bonus -->
                                <td style="background-color: <?php echo e($mainBg); ?>;" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec && $rec->bonus !== null ? (float) $rec->bonus : ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="2"
                                           @focus="setFormulaBar('D<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'bonus', value: \$event.target.value }, 'pr_bon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_bonus', value: \$event.target.value }, 'sops_bon_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- E..I: Linked from Absensi!FB..FF -->
                                <td style="background-color: <?php echo e($mainBg); ?>;" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('E<?php echo e($excelRow); ?>', '=Absensi!FB<?php echo e($slotOrder + 2); ?>')">
                                    <?php echo e($rec && $rec->duty_bongkar !== null ? number_format((float) $rec->duty_bongkar, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($mainBg); ?>;" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('F<?php echo e($excelRow); ?>', '=Absensi!FC<?php echo e($slotOrder + 2); ?>')">
                                    <?php echo e($rec && $rec->duty_muat !== null ? number_format((float) $rec->duty_muat, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($mainBg); ?>;" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('G<?php echo e($excelRow); ?>', '=Absensi!FD<?php echo e($slotOrder + 2); ?>')">
                                    <?php echo e($rec && $rec->duty_lembur !== null ? number_format((float) $rec->duty_lembur, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($mainBg); ?>;" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('H<?php echo e($excelRow); ?>', '=Absensi!FE<?php echo e($slotOrder + 2); ?>')">
                                    <?php echo e($rec && $rec->duty_overtime !== null ? number_format((float) $rec->duty_overtime, 0, ',', '.') : ''); ?>

                                </td>
                                <td style="background-color: <?php echo e($mainBg); ?>; color: #FF0000;" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('I<?php echo e($excelRow); ?>', '=Absensi!FF<?php echo e($slotOrder + 2); ?>')">
                                    <?php echo e($rec && $rec->absence_deduction !== null ? number_format((float) $rec->absence_deduction, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- J: Total =((SUM(C:H)-I)) -->
                                <td style="background-color: <?php echo e($mainBg); ?>;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('J<?php echo e($excelRow); ?>', '=((SUM(C<?php echo e($excelRow); ?>:H<?php echo e($excelRow); ?>)-I<?php echo e($excelRow); ?>))')">
                                    <?php echo e($rec && $rec->net_salary !== null ? number_format((float) $rec->net_salary, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- K: Month -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec?->month_note ?? ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="3"
                                           @focus="setFormulaBar('K<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'month_note', value: \$event.target.value }, 'pr_mon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_month_note', value: \$event.target.value }, 'sops_mon_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center">
                                </td>

                                <!-- L, M, N: /calendarDays -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('L<?php echo e($excelRow); ?>', '=C<?php echo e($excelRow); ?>/<?php echo e($calDays); ?>')">
                                    <?php echo e($rec && $rec->rate_per_calendar_day !== null ? number_format((float) $rec->rate_per_calendar_day, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('M<?php echo e($excelRow); ?>', '=J<?php echo e($excelRow); ?>/<?php echo e($calDays); ?>')">
                                    <?php echo e($rec && $rec->rate_per_calendar_day_net !== null ? number_format((float) $rec->rate_per_calendar_day_net, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('N<?php echo e($excelRow); ?>', '=(J<?php echo e($excelRow); ?>+<?php echo e((int) $dailyFactor); ?>)/<?php echo e($calDays); ?>')">
                                    <?php echo e($rec && $rec->adjusted_daily_rate !== null ? number_format((float) $rec->adjusted_daily_rate, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- O: Absensi note -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec?->absensi_note ?? ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="4"
                                           @focus="setFormulaBar('O<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'absensi_note', value: \$event.target.value }, 'pr_onote_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_absensi_note', value: \$event.target.value }, 'sops_onote_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center font-bold">
                                </td>

                                <!-- P: Reference Salary -->
                                <td style="background-color: <?php echo e($bcpBg); ?>;" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($rec && $rec->reference_base_salary !== null ? (float) $rec->reference_base_salary : ''); ?>"
                                           data-grid="payroll"
                                           data-row="<?php echo e($gridRow); ?>"
                                           data-col="5"
                                           @focus="setFormulaBar('P<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'reference_base_salary', value: \$event.target.value }, 'pr_ref_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_reference_base_salary', value: \$event.target.value }, 'sops_ref_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- Q: =C-P -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('Q<?php echo e($excelRow); ?>', '=C<?php echo e($excelRow); ?>-P<?php echo e($excelRow); ?>')">
                                    <?php echo e($rec && $rec->salary_variance !== null ? number_format((float) $rec->salary_variance, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- R, S: /workDays -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('R<?php echo e($excelRow); ?>', '=C<?php echo e($excelRow); ?>/<?php echo e($workDays); ?>')">
                                    <?php echo e($rec && $rec->rate_per_work_day !== null ? number_format((float) $rec->rate_per_work_day, 0, ',', '.') : ''); ?>

                                </td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('S<?php echo e($excelRow); ?>', '=J<?php echo e($excelRow); ?>/<?php echo e($workDays); ?>')">
                                    <?php echo e($rec && $rec->rate_per_work_day_net !== null ? number_format((float) $rec->rate_per_work_day_net, 0, ',', '.') : ''); ?>

                                </td>

                                <!-- T: Payment Status -->
                                <td class="bg-white p-0 text-center">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($rec): ?>
                                        <select <?php echo e($isLocked ? 'disabled' : ''); ?>

                                                @change="queueChange({ type: 'payroll_record', record_id: <?php echo e($rec->id); ?>, field: 'payment_status', value: $event.target.value }, 'pr_pay_<?php echo e($rec->id); ?>', true)"
                                                class="text-[11px] font-bold px-1 py-0.5 rounded <?php echo e($rec->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($rec->payment_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600')); ?>">
                                            <option value="unpaid" <?php echo e($rec->payment_status === 'unpaid' ? 'selected' : ''); ?>>Belum</option>
                                            <option value="pending" <?php echo e($rec->payment_status === 'pending' ? 'selected' : ''); ?>>Pending</option>
                                            <option value="paid" <?php echo e($rec->payment_status === 'paid' ? 'selected' : ''); ?>>Lunas</option>
                                        </select>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $payrollExtraCols; $ec++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <!-- ROW 30 EQUIVALENT: MASTER TOTALS ROW (Row 41 when 35 Ops slots) -->
                        <?php $r30 = $maxStafSlot + $maxPayrollOpsSlot + 2; ?>
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td style="background-color: #CCC1DA; left: 200px;" class="sheet-freeze excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('C<?php echo e($r30); ?>', '=SUM(C2:C<?php echo e($r30 - 1); ?>)')">
                                <?php echo e($regTotals['C30_base_salary'] !== null ? number_format((float) $regTotals['C30_base_salary'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="bg-white excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('D<?php echo e($r30); ?>', '=SUM(D6:D<?php echo e($r30 - 1); ?>)')">
                                <?php echo e($regTotals['D30_bonus'] !== null ? number_format((float) $regTotals['D30_bonus'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="bg-white excel-cell-formula text-right font-mono"><?php echo e($regTotals['E30_bongkar'] !== null ? number_format((float) $regTotals['E30_bongkar'], 0, ',', '.') : '0'); ?></td>
                            <td class="bg-white excel-cell-formula text-right font-mono"><?php echo e($regTotals['F30_muat'] !== null ? number_format((float) $regTotals['F30_muat'], 0, ',', '.') : '0'); ?></td>
                            <td class="bg-white excel-cell-formula text-right font-mono"><?php echo e($regTotals['G30_lembur'] !== null ? number_format((float) $regTotals['G30_lembur'], 0, ',', '.') : '0'); ?></td>
                            <td class="bg-white excel-cell-formula text-right font-mono"><?php echo e($regTotals['H30_overtime'] !== null ? number_format((float) $regTotals['H30_overtime'], 0, ',', '.') : '0'); ?></td>
                            <td style="color: #FF0000;" class="bg-white excel-cell-formula font-bold text-right font-mono"><?php echo e($regTotals['I30_absensi'] !== null ? number_format((float) $regTotals['I30_absensi'], 0, ',', '.') : '0'); ?></td>
                            <td style="background-color: #B6DEE8; font-size: 13px;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('J<?php echo e($r30); ?>', '=SUM(J2:J<?php echo e($r30 - 1); ?>)')">
                                <?php echo e($regTotals['J30_net_payroll'] !== null ? number_format((float) $regTotals['J30_net_payroll'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="excel-grid-blank"></td>
                            <td class="bg-white excel-cell-formula text-right font-mono"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 3; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td style="background-color: #CCC1DA;" class="excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('P<?php echo e($r30); ?>', '=SUM(P2:P<?php echo e($r30 - 1); ?>)')">
                                <?php echo e($regTotals['P30_reference_base'] !== null ? number_format((float) $regTotals['P30_reference_base'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td style="background-color: #CCC1DA;" class="excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('Q<?php echo e($r30); ?>', '=SUM(Q2:Q<?php echo e($r30 - 1); ?>)')">
                                <?php echo e($regTotals['Q30_salary_variance'] !== null ? number_format((float) $regTotals['Q30_salary_variance'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 3 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROW 31 EQUIVALENT: Payroll Target (#92D050) -->
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30 + 1); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 5; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td style="background-color: #92D050;" class="font-bold border-t border-black">Target</td>
                            <td style="background-color: #92D050;" class="p-0 border-t border-black">
                                <input type="number" step="1000" min="0"
                                       <?php echo e($isLocked ? 'disabled' : ''); ?>

                                       value="<?php echo e((float) ($totals['payroll_budget_target'] ?? 50000000)); ?>"
                                       @focus="setFormulaBar('J<?php echo e($r30 + 1); ?>', $event.target.value)"
                                       @input="queueChange({ type: 'period_config', field: 'payroll_target_budget', value: $event.target.value }, 'cfg_pay_target')"
                                       class="excel-cell-input text-right font-mono font-bold">
                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 10 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROW 32 EQUIVALENT: Borongan Trimming title + Payroll Selisih (#FCD5B6) -->
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30 + 2); ?></th>
                            <td class="sheet-freeze excel-grid-blank font-bold text-left" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank font-bold text-left text-[11.5px]" style="left: 84px;">Borongan Trimming</td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 5; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td style="background-color: #FCD5B6;" class="font-bold">Selisih</td>
                            <td style="background-color: #FCD5B6;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('J<?php echo e($r30 + 2); ?>', '=J<?php echo e($r30 + 1); ?>-J<?php echo e($r30); ?>')">
                                <?php echo e($totals['payroll_budget_variance'] !== null ? number_format((float) $totals['payroll_budget_variance'], 0, ',', '.') : number_format((float) ($totals['payroll_budget_target'] ?? 50000000), 0, ',', '.')); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 10 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROW 33 EQUIVALENT: Borongan Trimming Table Header -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum"><?php echo e($r30 + 3); ?></th>
                            <td class="sheet-freeze bg-white text-center border-t border-black" style="left: 40px;">No</td>
                            <td class="sheet-freeze bg-white text-center border-t border-black" style="left: 84px;">Nama</td>
                            <td class="sheet-freeze bg-white text-center border-t border-black" style="left: 200px;">Hasil Kg</td>
                            <td class="text-center border-t border-black">Rupiah</td>
                            <td class="text-center border-t border-black">Pend</td>
                            <td class="text-center border-t border-black">Total</td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 14 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROWS 34..36 EQUIVALENT: b Katri, b Har, Tika -->
                        <?php
                            $borPaidExcelRow = $maxBoronganSlot + 7;
                            $trimmingOrder = [
                                ['no' => 1, 'label' => 'b Katri', 'bor_cell' => 'J' . $borPaidExcelRow],
                                ['no' => 2, 'label' => 'b Har', 'bor_cell' => 'E' . $borPaidExcelRow],
                                ['no' => 3, 'label' => 'Tika', 'bor_cell' => 'O' . $borPaidExcelRow],
                            ];
                        ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $trimmingOrder; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tIdx => $tRow): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $bSum = $boronganByLower->get(strtolower($tRow['label']));
                                $paidVal = $bSum?->paid_wage;
                            ?>
                            <tr>
                                <th class="sheet-rownum"><?php echo e($r30 + 4 + $tIdx); ?></th>
                                <td class="sheet-freeze bg-white text-center" style="left: 40px;"><?php echo e($tRow['no']); ?></td>
                                <td class="sheet-freeze bg-white" style="left: 84px;"><?php echo e($bSum?->worker_name ?? $tRow['label']); ?></td>
                                <td class="sheet-freeze bg-white text-right font-mono" style="left: 200px;"><?php echo e($bSum && $bSum->total_hasil_kg !== null ? number_format((float) $bSum->total_hasil_kg, 2, ',', '.') : ''); ?></td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('D<?php echo e($r30 + 4 + $tIdx); ?>', '=Borongan!<?php echo e($tRow['bor_cell']); ?>')">
                                    <?php echo e($paidVal !== null ? number_format((float) $paidVal, 0, ',', '.') : '0'); ?>

                                </td>
                                <td class="bg-white text-right font-mono"><?php echo e($bSum && $bSum->pending_wage !== null ? number_format((float) $bSum->pending_wage, 0, ',', '.') : ''); ?></td>
                                <td class="bg-white excel-cell-formula text-right font-mono">
                                    <?php echo e($paidVal !== null ? number_format((float) $paidVal, 0, ',', '.') : '0'); ?>

                                </td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 14 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <!-- ROW 37 EQUIVALENT: Borongan Subtotal F37 (#B6DEE8) -->
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30 + 7); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <td colspan="2" style="background-color: #B6DEE8;" class="text-center font-bold"></td>
                            <td style="background-color: #B6DEE8; font-size: 13px;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('F<?php echo e($r30 + 7); ?>', '=SUM(F<?php echo e($r30 + 4); ?>:F<?php echo e($r30 + 6); ?>)')">
                                <?php echo e($totals['total_trimming_paid'] !== null ? number_format((float) $totals['total_trimming_paid'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 14 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROW 38 EQUIVALENT: Trimming Target + OVERALL TOTAL (#FFFF00 Yellow Bahnschrift 16pt) -->
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30 + 8); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <td class="excel-grid-blank"></td>
                            <td style="background-color: #92D050;" class="font-bold border-t border-black">Target</td>
                            <td style="background-color: #92D050;" class="p-0 border-t border-black">
                                <input type="number" step="1000" min="0"
                                       <?php echo e($isLocked ? 'disabled' : ''); ?>

                                       value="<?php echo e((float) ($totals['trimming_budget_target'] ?? 10000000)); ?>"
                                       @focus="setFormulaBar('F<?php echo e($r30 + 8); ?>', $event.target.value)"
                                       @input="queueChange({ type: 'period_config', field: 'trimming_target_budget', value: $event.target.value }, 'cfg_trim_target')"
                                       class="excel-cell-input text-right font-mono font-bold">
                            </td>
                            <td class="excel-grid-blank"></td>
                            <td colspan="2" style="background-color: #FFFF00;" class="excel-bahnschrift text-center border-t border-black">
                                Total
                            </td>
                            <td colspan="2" style="background-color: #FFFF00;" class="excel-bahnschrift excel-cell-formula text-center border-t border-black font-mono"
                                @click="setFormulaBar('J<?php echo e($r30 + 8); ?>', '=J<?php echo e($r30); ?>+F<?php echo e($r30 + 7); ?>')">
                                <?php echo e($totals['overall_payroll_total'] !== null ? number_format((float) $totals['overall_payroll_total'], 0, ',', '.') : '0'); ?>

                            </td>
                            <td class="bg-white excel-cell-formula text-right font-mono border-t border-black"
                                @click="setFormulaBar('L<?php echo e($r30 + 8); ?>', '=J<?php echo e($r30 + 8); ?>')">
                                <?php echo e($totals['overall_payroll_total'] !== null ? number_format((float) $totals['overall_payroll_total'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 8 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROW 39 EQUIVALENT: Trimming Selisih + OVERALL TARGET (#92D050 Green Bahnschrift 16pt) -->
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30 + 9); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <td class="excel-grid-blank"></td>
                            <td style="background-color: #FCD5B6;" class="font-bold">Selisih</td>
                            <td style="background-color: #FCD5B6;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('F<?php echo e($r30 + 9); ?>', '=F<?php echo e($r30 + 8); ?>-F<?php echo e($r30 + 7); ?>')">
                                <?php echo e($totals['trimming_budget_variance'] !== null ? number_format((float) $totals['trimming_budget_variance'], 0, ',', '.') : number_format((float) ($totals['trimming_budget_target'] ?? 10000000), 0, ',', '.')); ?>

                            </td>
                            <td class="excel-grid-blank"></td>
                            <td colspan="2" style="background-color: #92D050;" class="excel-bahnschrift text-center">
                                Target
                            </td>
                            <td colspan="2" style="background-color: #92D050;" class="excel-bahnschrift excel-cell-formula text-center font-mono"
                                @click="setFormulaBar('J<?php echo e($r30 + 9); ?>', '=F<?php echo e($r30 + 8); ?>+J<?php echo e($r30 + 1); ?>')">
                                <?php echo e($totals['overall_budget_target'] !== null ? number_format((float) $totals['overall_budget_target'], 0, ',', '.') : '60.000.000'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 9 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>

                        <!-- ROW 40 EQUIVALENT: OVERALL SELISIH (#FCD5B6 Apricot Bahnschrift 16pt) -->
                        <tr>
                            <th class="sheet-rownum"><?php echo e($r30 + 10); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 4; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td colspan="2" style="background-color: #FCD5B6;" class="excel-bahnschrift text-center">
                                Selisih
                            </td>
                            <td colspan="2" style="background-color: #FCD5B6;" class="excel-bahnschrift excel-cell-formula text-center font-mono"
                                @click="setFormulaBar('J<?php echo e($r30 + 10); ?>', '=J<?php echo e($r30 + 9); ?>-J<?php echo e($r30 + 8); ?>')">
                                <?php echo e($totals['overall_budget_variance'] !== null ? number_format((float) $totals['overall_budget_variance'], 0, ',', '.') : number_format((float) ($totals['overall_budget_target'] ?? 60000000), 0, ',', '.')); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 9 + $payrollExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                    </tbody>
                </table>
            </div>

        <?php elseif($activeTab === 'thr'): ?>
            <!-- ===================== SHEET 4: THR (1:1 EXCEL + FULL ANALISA GRID) ===================== -->
            <?php
                $thrRowEnd = $maxThrSlot + 1;
                $thrTotalCols = 26;
                $thrExtraCols = $thrTotalCols - 7;
            ?>
            <div class="excel-sheet-wrap flex-1 rounded-lg shadow-xs"
                 @focusin="handleCollabFocusIn($event)"
                 @focusout="handleCollabFocusOut($event)">
                <table class="excel-table">
                    <colgroup>
                        <col style="width: 40px; min-width: 40px; max-width: 40px;">
                        <col style="width: 48px; min-width: 48px; max-width: 48px;">
                        <col style="width: 150px;"><col style="width: 124px;"><col style="width: 104px;"><col style="width: 134px;"><col style="width: 120px;"><col style="width: 190px;">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $thrExtraCols; $ec++): ?>
                            <col style="width: 96px;">
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </colgroup>
                    <thead>
                        <?php echo $__env->make('livewire.partials.sheet-column-letters', [
                            'columnCount' => $thrTotalCols,
                            'freezeLefts' => [1 => 40],
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th class="sheet-freeze bg-white text-center font-bold" style="left: 40px; width: 48px; min-width: 48px; max-width: 48px;">N0</th>
                            <th class="bg-white text-center font-bold">Nama</th>
                            <th class="bg-white text-center font-bold">Salary</th>
                            <th class="bg-white text-center font-bold">Month</th>
                            <th class="bg-white text-center font-bold">THR</th>
                            <th class="bg-white text-center font-bold">Status Bayar</th>
                            <th class="bg-white text-center font-bold">Catatan</th>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $thrExtraCols; $ec++): ?>
                                <th class="excel-grid-blank"></th>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($slotOrder = 1; $slotOrder <= $maxThrSlot; $slotOrder++): ?>
                            <?php
                                $thr = $thrBySlot->get($slotOrder);
                                $excelRow = $slotOrder + 1; // Rows 2..36
                                $empName = $thr?->employee?->name ?? '';
                                $employeeId = $thr?->employee_id;
                            ?>
                            <tr wire:key="thr-slot-<?php echo e($slotOrder); ?>">
                                <th class="sheet-rownum"><?php echo e($excelRow); ?></th>
                                <!-- A: N0 (only Col A frozen horizontally on THR) -->
                                <td class="sheet-freeze bg-white text-center <?php echo e($slotOrder >= 4 ? 'font-bold' : ''); ?>" style="left: 40px; width: 48px; min-width: 48px; max-width: 48px;">
                                    <?php echo e($slotOrder); ?>

                                </td>

                                <!-- B: Nama -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($empName); ?>"
                                           data-grid="thr"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="0"
                                           @focus="setFormulaBar('B<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'name', value: \$event.target.value }, 'slot_ops_name_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input">
                                </td>

                                <!-- C: Salary -->
                                <td class="bg-white p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($thr && $thr->base_salary !== null ? (float) $thr->base_salary : ''); ?>"
                                           data-grid="thr"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="1"
                                           @focus="setFormulaBar('C<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'base_salary', value: \$event.target.value }, 'thr_sal_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_base_salary', value: \$event.target.value }, 'sthr_sal_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- D: Month -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($thr?->month_note ?? ($thr && $thr->service_months !== null ? $thr->service_months : '')); ?>"
                                           data-grid="thr"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="2"
                                           @focus="setFormulaBar('D<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'month_note', value: \$event.target.value }, 'thr_mon_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_month_note', value: \$event.target.value }, 'sthr_mon_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center font-mono">
                                </td>

                                <!-- E: THR -->
                                <td class="bg-white p-0">
                                    <input type="number" step="0.01" min="0"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($thr && $thr->thr_amount !== null ? (float) $thr->thr_amount : ''); ?>"
                                           data-grid="thr"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="3"
                                           @focus="setFormulaBar('E<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'thr_amount', value: \$event.target.value }, 'thr_amt_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_thr_amount', value: \$event.target.value }, 'sthr_amt_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono font-bold">
                                </td>

                                <!-- F: Payment Status -->
                                <td class="bg-white p-0 text-center">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($thr): ?>
                                        <select <?php echo e($isLocked ? 'disabled' : ''); ?>

                                                @change="queueChange({ type: 'thr_record', thr_id: <?php echo e($thr->id); ?>, field: 'payment_status', value: $event.target.value }, 'thr_pay_<?php echo e($thr->id); ?>', true)"
                                                class="text-[11px] font-bold px-1 py-0.5 rounded <?php echo e($thr->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($thr->payment_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600')); ?>">
                                            <option value="unpaid" <?php echo e($thr->payment_status === 'unpaid' ? 'selected' : ''); ?>>Belum</option>
                                            <option value="pending" <?php echo e($thr->payment_status === 'pending' ? 'selected' : ''); ?>>Pending</option>
                                            <option value="paid" <?php echo e($thr->payment_status === 'paid' ? 'selected' : ''); ?>>Lunas</option>
                                        </select>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </td>

                                <!-- G: Notes -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           <?php echo e($isLocked ? 'disabled' : ''); ?>

                                           value="<?php echo e($thr?->notes ?? ''); ?>"
                                           data-grid="thr"
                                           data-row="<?php echo e($slotOrder); ?>"
                                           data-col="4"
                                           @focus="setFormulaBar('G<?php echo e($excelRow); ?>', $event.target.value)"
                                           @input="<?php echo e($thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'notes', value: \$event.target.value }, 'thr_note_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_notes', value: \$event.target.value }, 'sthr_note_{$slotOrder}')"); ?>"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input">
                                </td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($ec = 0; $ec < $thrExtraCols; $ec++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="sheet-rownum"><?php echo e($thrRowEnd + 1); ?></th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 3; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <td style="font-size: 13px;" class="bg-white excel-cell-formula font-bold text-right font-mono border-t border-black"
                                @click="setFormulaBar('E<?php echo e($thrRowEnd + 1); ?>', '=SUM(E2:E<?php echo e($thrRowEnd); ?>)')">
                                <?php echo e($thrData['E26_total_thr'] !== null ? number_format((float) $thrData['E26_total_thr'], 0, ',', '.') : '0'); ?>

                            </td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($bc = 0; $bc < 2 + $thrExtraCols; $bc++): ?><td class="excel-grid-blank"></td><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($blankRow = $thrRowEnd + 2; $blankRow <= max(44, $thrRowEnd + 8); $blankRow++): ?>
                            <tr>
                                <th class="sheet-rownum"><?php echo e($blankRow); ?></th>
                                <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($cBlank = 2; $cBlank <= $thrTotalCols; $cBlank++): ?>
                                    <td class="excel-grid-blank"></td>
                                <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <!-- 3. ANALISA-STYLE BOTTOM SHEET TABS BAR (WARNA BERBEDA PER LEMBAR, TANPA TEKS KANAN BAWAH) -->
    <div class="relative z-[60] h-10 bg-slate-100 border-t border-slate-200 px-3 sm:px-4 flex items-center justify-between text-xs bottom-tabs shrink-0 select-none">
        <div class="flex items-center space-x-1 overflow-x-auto py-1 min-w-0 flex-1">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tabPalettes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tabKey => $tabCfg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $isCurrentTab = $activeTab === $tabKey;
                    $tabStyle = $isCurrentTab
                        ? "background-color: {$tabCfg['active']}; color: #ffffff; border-color: {$tabCfg['active']};"
                        : "background-color: {$tabCfg['idle']}; color: {$tabCfg['text']}; border-color: {$tabCfg['active']};";
                ?>
                <button type="button"
                        @click="flushPending(true).then(() => switchCollabTab('<?php echo e($tabKey); ?>'))"
                        style="<?php echo e($tabStyle); ?>"
                        class="px-3 py-1 rounded-t-lg border font-medium transition-all flex items-center gap-1.5 whitespace-nowrap <?php echo e($isCurrentTab ? 'shadow-2xs font-bold' : ''); ?>">
                    <span><?php echo e($tabCfg['label']); ?></span>
                </button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>

    <!-- MODAL 1: PILIH & KELOLA KARYAWAN MASTER -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showEmployeeModal): ?>
        <template x-teleport="<?php echo e('body'); ?>">
            <div class="fixed inset-0 z-[1000] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs" wire:click="$set('showEmployeeModal', false)"></div>
                <div class="min-h-full flex items-center justify-center p-4">
                    <div class="relative z-10 w-full max-w-4xl rounded-2xl bg-white border border-[#DCE3EC] shadow-2xl overflow-hidden" @click.stop>
                    <div class="px-6 py-4 border-b border-[#E5EAF0] flex items-center justify-between bg-[#F5F7FA]">
                        <div>
                            <h3 class="text-base font-extrabold text-[#263445]">Pilih &amp; Kelola Master Karyawan</h3>
                            <p class="text-xs text-[#7B8794]">Pilih karyawan aktif untuk periode <?php echo e($period->monthlyWorkspace->name); ?> <?php echo e($period->operationalYear->year); ?> atau tambah/edit data master.</p>
                        </div>
                        <button type="button" wire:click="$set('showEmployeeModal', false)" class="text-slate-400 hover:text-slate-600 text-xl font-bold px-2">&times;</button>
                    </div>

                    <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6 max-h-[75vh] overflow-y-auto">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-[#263445]">Daftar Karyawan Master (<?php echo e($masterEmployees->count()); ?>)</h4>
                                <button type="button" wire:click="assignSelectedEmployees"
                                        class="px-3.5 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                                    Tetapkan Terpilih ke Bulan Ini
                                </button>
                            </div>

                            <div class="border border-[#E5EAF0] rounded-xl divide-y divide-[#E5EAF0] max-h-80 overflow-y-auto">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $masterEmployees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $emp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <div class="p-3 flex items-center justify-between gap-2 hover:bg-slate-50">
                                        <label class="flex items-center gap-2.5 flex-1 min-w-0 cursor-pointer">
                                            <input type="checkbox" value="<?php echo e($emp->id); ?>" wire:model="selectedEmployeeIds"
                                                   <?php echo e(!$emp->is_active ? 'disabled' : ''); ?>

                                                   class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-[#263445] truncate">
                                                    <?php echo e($emp->name); ?>

                                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$emp->is_active): ?><span class="text-[10px] text-rose-600">(Nonaktif)</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                                </p>
                                                <p class="text-[11px] text-[#7B8794] font-mono">
                                                    <?php echo e(strtoupper($emp->role_type)); ?> &bull; Gaji: <?php echo e((float) $emp->base_salary > 0 ? 'Rp ' . number_format((float) $emp->base_salary, 0, ',', '.') : '-'); ?>

                                                </p>
                                            </div>
                                        </label>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button type="button" wire:click="editMasterEmployee(<?php echo e($emp->id); ?>)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-[#263445]">Edit</button>
                                            <button type="button" wire:click="archiveMasterEmployee(<?php echo e($emp->id); ?>)" wire:confirm="Arsipkan karyawan <?php echo e($emp->name); ?>?" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-[11px] font-bold text-rose-700">Arsip</button>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <p class="p-4 text-xs text-center text-[#7B8794]">Belum ada data karyawan master. Silakan tambah di form sebelah kanan.</p>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </div>

                        <div class="space-y-3 bg-[#F5F7FA] p-4 rounded-xl border border-[#E5EAF0]">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($editingEmployeeId): ?>
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800">Edit Master Karyawan</h4>
                                    <button type="button" wire:click="$set('editingEmployeeId', null)" class="text-xs text-[#7B8794] hover:underline">Batal Edit</button>
                                </div>
                                <form wire:submit.prevent="updateMasterEmployee" class="space-y-2.5 text-xs">
                                    <div>
                                        <label class="block font-bold text-[#263445] mb-1">Nama Lengkap *</label>
                                        <input type="text" wire:model="editEmpName" required class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Kode</label>
                                            <input type="text" wire:model="editEmpCode" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                        </div>
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Tipe Peran</label>
                                            <select wire:model="editEmpRole" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white">
                                                <option value="operasional">Operasional</option>
                                                <option value="staf">Staf</option>
                                                <option value="borongan">Borongan</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Gaji Pokok Master</label>
                                            <input type="number" step="0.01" min="0" wire:model="editEmpSalary" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                        </div>
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Gaji Acuan (Base)</label>
                                            <input type="number" step="0.01" min="0" wire:model="editEmpRefSalary" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold">Simpan Perubahan Master</button>
                                </form>
                            <?php else: ?>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800">Tambah Karyawan Master Baru</h4>
                                <form wire:submit.prevent="createMasterEmployee" class="space-y-2.5 text-xs">
                                    <div>
                                        <label class="block font-bold text-[#263445] mb-1">Nama Lengkap *</label>
                                        <input type="text" wire:model="newEmpName" required placeholder="Nama karyawan..." class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['newEmpName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-rose-600 text-[11px] mt-0.5"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Kode (Opsional)</label>
                                            <input type="text" wire:model="newEmpCode" placeholder="EMP-001" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['newEmpCode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-rose-600 text-[11px] mt-0.5"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                        </div>
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Tipe Peran</label>
                                            <select wire:model="newEmpRole" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white">
                                                <option value="operasional">Operasional</option>
                                                <option value="staf">Staf</option>
                                                <option value="borongan">Borongan</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Gaji Pokok (Rp)</label>
                                            <input type="number" step="0.01" min="0" wire:model="newEmpSalary" placeholder="Opsional" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                        </div>
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Gaji Acuan (Rp)</label>
                                            <input type="number" step="0.01" min="0" wire:model="newEmpRefSalary" placeholder="Opsional" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                        </div>
                                    </div>
                                    <label class="flex items-center gap-2 text-xs text-[#526780] pt-1">
                                        <input type="checkbox" wire:model="newEmpAutoAssign" class="rounded border-slate-300 text-emerald-700">
                                        <span>Langsung tetapkan ke bulan <?php echo e($period->monthlyWorkspace->name); ?> <?php echo e($period->operationalYear->year); ?></span>
                                    </label>
                                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold">Simpan Karyawan Baru</button>
                                </form>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </template>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <!-- MODAL 2: AUDIT FORMULA & REFERENSI EKSTERNAL -->
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showAuditModal): ?>
        <template x-teleport="<?php echo e('body'); ?>">
            <div class="fixed inset-0 z-[1000] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs" wire:click="$set('showAuditModal', false)"></div>
                <div class="min-h-full flex items-center justify-center p-4">
                    <div class="relative z-10 w-full max-w-3xl rounded-2xl bg-white border border-[#DCE3EC] shadow-2xl overflow-hidden" @click.stop>
                        <div class="px-6 py-4 border-b border-[#E5EAF0] flex items-center justify-between bg-amber-50">
                            <div>
                                <h3 class="text-base font-extrabold text-amber-950">Audit Dependensi Formula Eksternal</h3>
                                <p class="text-xs text-amber-800">Daftar <?php echo e($externalAudit['unresolved_formula_count']); ?> formula dari workbook referensi yang membutuhkan file eksternal atau konfirmasi Owner.</p>
                            </div>
                            <button type="button" wire:click="$set('showAuditModal', false)" class="text-amber-700 hover:text-amber-950 text-xl font-bold">&times;</button>
                        </div>
                        <div class="p-6 max-h-[70vh] overflow-y-auto space-y-4 text-xs">
                            <div class="border border-[#E5EAF0] rounded-xl overflow-hidden">
                                <table class="w-full text-left">
                                    <thead class="bg-slate-50 border-b border-[#E5EAF0] text-[#7B8794] uppercase text-[11px]">
                                        <tr>
                                            <th class="py-2 px-3">Lembar &amp; Sel</th>
                                            <th class="py-2 px-3">Formula Excel</th>
                                            <th class="py-2 px-3">Workbook Hilang</th>
                                            <th class="py-2 px-3">Dependensi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#E5EAF0]">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $externalAudit['external_references']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ref): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr>
                                                <td class="py-2 px-3 font-bold text-[#263445]"><?php echo e($ref['cells']); ?></td>
                                                <td class="py-2 px-3 font-mono text-amber-800"><?php echo e($ref['excel_formula_pattern']); ?></td>
                                                <td class="py-2 px-3 font-mono"><?php echo e($ref['missing_workbook']); ?></td>
                                                <td class="py-2 px-3 text-[#526780]"><?php echo e($ref['expected_dependency']); ?></td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="space-y-1.5">
                                <h4 class="font-bold text-[#263445]">Catatan Perbedaan Workbook:</h4>
                                <ul class="list-disc pl-5 space-y-1 text-[#526780]">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $externalAudit['workbook_discrepancies']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $disc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li><strong><?php echo e($disc['sheet']); ?> (<?php echo e($disc['cells']); ?>)</strong>: <?php echo e($disc['detail']); ?></li>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>

    <?php
        $__scriptKey = '1712733913-1';
        ob_start();
    ?>
<script>
window.payrollWorkspaceController = function ($wire, isLocked, periodId, initialTab, initialVersions) {
    return {
        isLocked: !!isLocked,
        periodId: Number(periodId || 0),
        activeTab: String(initialTab || 'absensi'),
        saveState: 'saved',
        saveLabel: 'Tersimpan',
        activeCoord: 'A1',
        activeFormula: '',
        pendingMap: {},
        debounceTimer: null,
        cellVersions: Object.assign({}, initialVersions || {}),
        activeDomSig: null,
        activeCollabKey: null,
        activeFocusEl: null,
        collabChannel: null,
        collabUnsubStatus: null,
        realtimeState: 'idle',
        onlineMembers: [],
        remoteEditors: {},
        remoteTypingSummary: '',
        typingClearTimer: null,
        pendingRemoteRefresh: false,

        init() {
            if (window.DadhenRealtime && this.periodId) {
                this.collabUnsubStatus = window.DadhenRealtime.onStatusChange((state) => {
                    this.realtimeState = state;
                });
                this.collabChannel = window.DadhenRealtime.join('payroll.period.' + this.periodId, {
                    onHere: (members) => {
                        this.onlineMembers = members || [];
                    },
                    onJoining: (member, members) => {
                        this.onlineMembers = members || [];
                        if (member && Number(member.id) !== Number(window.DadhenRealtime.getCurrentUser().id)) {
                            window.DadhenRealtime.notify(member.name + ' bergabung ke Payroll', 'info', 'pay-join:' + member.id, 3000);
                        }
                    },
                    onLeaving: (member, members) => {
                        this.onlineMembers = members || [];
                        if (member) {
                            Object.keys(this.remoteEditors).forEach((sig) => {
                                if (Number(this.remoteEditors[sig]?.userId) === Number(member.id)) {
                                    this.clearRemoteHighlight(sig);
                                }
                            });
                        }
                    },
                    onError: () => {
                        this.realtimeState = 'unavailable';
                    },
                    whispers: {
                        'cell-focus': (payload) => {
                            if (!payload || !payload.dom_sig || payload.tab !== this.currentTab()) return;
                            this.clearRemoteForTabId(payload.tab_id, payload.dom_sig);
                            this.setRemoteHighlight(payload.dom_sig, payload);
                        },
                        'cell-typing': (payload) => {
                            if (!payload) return;
                            const editorName = payload.user_name || 'Owner';
                            const label = payload.coord || (payload.tab ? payload.tab.toUpperCase() : 'Payroll');
                            this.remoteTypingSummary = editorName + ' sedang mengetik (' + label + ')...';
                            if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
                            this.typingClearTimer = setTimeout(() => { this.remoteTypingSummary = ''; }, 3000);

                            window.DadhenRealtime.notify(
                                editorName + ' sedang mengedit ' + label,
                                'info',
                                'pay-typing:' + (payload.user_id || editorName) + ':' + (payload.dom_sig || label),
                                4500
                            );

                            if (payload.tab !== this.currentTab() || !payload.dom_sig) return;
                            this.clearRemoteForTabId(payload.tab_id, payload.dom_sig);
                            this.setRemoteHighlight(payload.dom_sig, payload);

                            const targetEl = this.findElementByDomSig(payload.dom_sig);
                            if (targetEl && document.activeElement !== targetEl && this.activeDomSig !== payload.dom_sig) {
                                targetEl.value = payload.value !== undefined && payload.value !== null ? String(payload.value) : '';
                            }
                        },
                        'cell-blur': (payload) => {
                            if (!payload || !payload.dom_sig) return;
                            this.clearRemoteHighlight(payload.dom_sig);
                            if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
                            this.remoteTypingSummary = '';
                        },
                    },
                    events: {
                        '.PayrollPeriodUpdated': (payload) => {
                            if (!payload || Number(payload.period_id) !== Number(this.periodId)) return;
                            const editorName = payload.editor?.name || 'Owner';
                            this.remoteTypingSummary = '';

                            if (payload.versions && typeof payload.versions === 'object') {
                                Object.entries(payload.versions).forEach(([k, ver]) => {
                                    if (this.activeCollabKey === k || this.pendingMap[k]) {
                                        window.DadhenRealtime.notify(
                                            'Perhatian: Sel ini baru disimpan oleh ' + editorName + '. Menyimpan edit Anda akan dicegah jika berbenturan.',
                                            'warning',
                                            'pay-concurrent:' + k,
                                            2500
                                        );
                                    } else {
                                        this.cellVersions[k] = Number(ver || 0);
                                    }
                                });
                            }

                            let touchedActiveCell = false;
                            if (Array.isArray(payload.applied_changes)) {
                                payload.applied_changes.forEach((ch) => {
                                    if (ch.dom_sig) {
                                        this.clearRemoteHighlight(ch.dom_sig);
                                    }
                                    if (this.activeCollabKey === ch.collab_key || (ch.dom_sig && this.activeDomSig === ch.dom_sig)) {
                                        touchedActiveCell = true;
                                        return;
                                    }
                                    if (payload.tab === this.currentTab() && ch.dom_sig) {
                                        const el = this.findElementByDomSig(ch.dom_sig);
                                        if (el && document.activeElement !== el) {
                                            el.value = ch.value !== undefined && ch.value !== null ? String(ch.value) : '';
                                        }
                                    }
                                });
                            }

                            const actionLabel = payload.action === 'batch_saved'
                                ? 'memperbarui data ' + String(payload.tab || 'Payroll').toUpperCase()
                                : 'memperbarui struktur Payroll';
                            window.DadhenRealtime.notify(
                                editorName + ' ' + actionLabel + ' (' + (payload.saved_at || '') + ')',
                                'success',
                                'pay-saved:' + (payload.editor?.id || editorName) + ':' + (payload.saved_at || ''),
                                1500
                            );

                            if (!touchedActiveCell && !this.activeFocusEl && Object.keys(this.pendingMap).length === 0) {
                                $wire.$refresh();
                            } else {
                                this.pendingRemoteRefresh = true;
                            }
                        },
                    },
                });
            }
        },

        destroy() {
            if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
            if (this.collabUnsubStatus) this.collabUnsubStatus();
            this.collabChannel?.leave();
            this.collabChannel = null;
        },

        currentTab() {
            return this.$el?.dataset?.activeTab || this.activeTab || 'absensi';
        },

        switchCollabTab(tabKey) {
            this.activeTab = tabKey;
            this.remoteEditors = {};
            this.activeDomSig = null;
            this.activeCollabKey = null;
            this.activeFocusEl = null;
            return $wire.switchTab(tabKey);
        },

        resolveDomSig(el) {
            if (!el || (el.tagName !== 'INPUT' && el.tagName !== 'SELECT')) return '';
            const tr = el.closest('tr');
            const td = el.closest('td, th');
            const table = el.closest('table');
            const tbody = el.closest('tbody, tfoot, thead');
            if (!tr || !td || !table || !tbody) return '';
            const section = tbody.tagName.toLowerCase();
            const trIdx = Array.prototype.indexOf.call(tbody.children, tr);
            const tdIdx = Array.prototype.indexOf.call(tr.children, td);
            return this.currentTab() + ':' + section + ':' + trIdx + ':' + tdIdx;
        },

        findElementByDomSig(sig) {
            if (!sig) return null;
            const parts = String(sig).split(':');
            if (parts.length !== 4 || parts[0] !== this.currentTab()) return null;
            const section = parts[1];
            const trIdx = parseInt(parts[2], 10);
            const tdIdx = parseInt(parts[3], 10);
            const table = this.$el?.querySelector('.excel-sheet-wrap table');
            if (!table) return null;
            const container = table.querySelector(section);
            if (!container || !container.children[trIdx]) return null;
            const cell = container.children[trIdx].children[tdIdx];
            if (!cell) return null;
            return cell.querySelector('input, select');
        },

        handleCollabFocusIn(event) {
            const el = event.target;
            if (!el || (el.tagName !== 'INPUT' && el.tagName !== 'SELECT')) return;
            const sig = this.resolveDomSig(el);
            this.activeFocusEl = el;
            this.activeDomSig = sig;

            if (sig && this.remoteEditors[sig] && window.DadhenRealtime) {
                window.DadhenRealtime.notify(
                    this.remoteEditors[sig].userName + ' sedang mengedit sel ini saat ini.',
                    'warning',
                    'pay-busy:' + sig,
                    3000
                );
            }
            if (sig) {
                this.collabChannel?.whisper('cell-focus', {
                    tab: this.currentTab(),
                    dom_sig: sig,
                    coord: this.activeCoord || this.currentTab().toUpperCase(),
                });
            }
        },

        handleCollabFocusOut(event) {
            const sig = this.activeDomSig;
            this.activeFocusEl = null;
            this.activeDomSig = null;
            this.activeCollabKey = null;
            if (sig) {
                this.collabChannel?.whisper('cell-blur', { tab: this.currentTab(), dom_sig: sig });
            }
            if (this.pendingRemoteRefresh && Object.keys(this.pendingMap).length === 0) {
                this.pendingRemoteRefresh = false;
                $wire.$refresh();
            }
        },

        setRemoteHighlight(sig, payload) {
            this.remoteEditors[sig] = {
                tabId: payload.tab_id,
                userId: payload.user_id,
                userName: payload.user_name || 'Owner',
            };
            const el = this.findElementByDomSig(sig);
            const td = el ? el.closest('td') : null;
            if (td) {
                td.classList.add('is-remote-payroll-editing');
                td.setAttribute('data-remote-editor', payload.user_name || 'Owner');
            }
        },

        clearRemoteForTabId(tabId, keepSig) {
            Object.keys(this.remoteEditors).forEach((sig) => {
                if (sig !== keepSig && this.remoteEditors[sig]?.tabId === tabId) {
                    this.clearRemoteHighlight(sig);
                }
            });
        },

        clearRemoteHighlight(sig) {
            delete this.remoteEditors[sig];
            const el = this.findElementByDomSig(sig);
            const td = el ? el.closest('td') : null;
            if (td) {
                td.classList.remove('is-remote-payroll-editing');
                td.removeAttribute('data-remote-editor');
            }
        },

        handleConflict(detail) {
            this.saveState = 'error';
            this.saveLabel = 'Konflik disinkronkan';
            if (detail && detail.collabKey && detail.currentVersion !== undefined) {
                this.cellVersions[detail.collabKey] = Number(detail.currentVersion || 0);
            }
            this.activeFocusEl = null;
            this.activeCollabKey = null;
            this.pendingMap = {};
            $wire.$refresh();
        },

        setFormulaBar(coord, formulaOrValue) {
            this.activeCoord = coord || 'A1';
            this.activeFormula = (formulaOrValue !== null && formulaOrValue !== undefined) ? String(formulaOrValue) : '';
        },

        colIndexToLetter(num) {
            let s = '';
            while (num > 0) {
                const mod = (num - 1) % 26;
                s = String.fromCharCode(65 + mod) + s;
                num = Math.floor((num - 1) / 26);
            }
            return s;
        },

        onAbsFocus(event) {
            const el = event.target;
            if (!el || el.tagName !== 'INPUT' || !el.dataset.d) return;
            const row = parseInt(el.dataset.row, 10) + 2;
            const col = parseInt(el.dataset.col, 10) + 2; // col 1 => C (3)
            this.setFormulaBar(this.colIndexToLetter(col) + row, el.value);
        },

        onAbsInput(event) {
            const el = event.target;
            if (!el || el.tagName !== 'INPUT' || !el.dataset.d) return;
            const attId = el.dataset.att;
            const slotOrder = parseInt(el.dataset.row, 10);
            const dayNum = parseInt(el.dataset.d, 10);
            const field = el.dataset.f;
            const val = el.value;

            if (attId) {
                this.queueChange({ type: 'absensi_day', attendance_id: parseInt(attId, 10), day_number: dayNum, field: field, value: val }, `abs_${attId}_${dayNum}_${field}`);
            } else {
                this.queueChange({ type: 'slot_ops', slot_order: slotOrder, field: 'absensi_day', day_number: dayNum, sub_field: field, value: val }, `sops_${slotOrder}_${dayNum}_${field}`);
            }
        },

        queueChange(payload, key, immediate = false) {
            if (this.isLocked) return;
            const enriched = Object.assign({}, payload, {
                collab_key: key,
                dom_sig: this.activeDomSig || '',
                expected_version: Number(this.cellVersions[key] || 0),
            });
            this.activeCollabKey = key;
            this.pendingMap[key] = enriched;
            this.saveState = 'dirty';
            this.saveLabel = 'Memproses...';
            if (payload && payload.value !== undefined) {
                this.activeFormula = String(payload.value ?? '');
            }

            if (this.collabChannel && this.activeDomSig) {
                this.collabChannel.whisperDebounced('pay:' + this.activeDomSig, 'cell-typing', {
                    tab: this.currentTab(),
                    dom_sig: this.activeDomSig,
                    collab_key: key,
                    coord: this.activeCoord || this.currentTab().toUpperCase(),
                    value: payload.value ?? '',
                }, 140);
            }

            if (this.debounceTimer) clearTimeout(this.debounceTimer);
            if (immediate) {
                this.flushPending(true);
            } else {
                this.debounceTimer = setTimeout(() => this.flushPending(false), 450);
            }
        },

        async flushPending(force = false) {
            if (this.debounceTimer) {
                clearTimeout(this.debounceTimer);
                this.debounceTimer = null;
            }
            const entries = Object.values(this.pendingMap);
            if (entries.length === 0) return true;

            this.pendingMap = {};
            this.saveState = 'saving';
            this.saveLabel = 'Memproses...';

            try {
                const res = await $wire.saveBatch(entries);
                if (res && res.versions && typeof res.versions === 'object') {
                    Object.assign(this.cellVersions, res.versions);
                }
                if (res && res.status === 'conflict') {
                    this.markError('Konflik data disinkronkan');
                    return false;
                }
                if (res && res.status === 'error') {
                    this.markError(res.message);
                    return false;
                }
                this.markSaved();
                return true;
            } catch (err) {
                this.markError('Gagal menghubungi server');
                return false;
            }
        },

        markSaved() {
            if (Object.keys(this.pendingMap).length === 0) {
                this.saveState = 'saved';
                this.saveLabel = 'Tersimpan';
            }
        },

        markError(msg) {
            this.saveState = 'error';
            this.saveLabel = msg || 'Kesalahan';
        },

        handleGridKey(event) {
            const el = event.target;
            if (!el || el.tagName !== 'INPUT') return;
            const table = el.closest('table');
            const grid = el.dataset.grid || table?.dataset.grid;
            const row = parseInt(el.dataset.row, 10);
            const col = parseInt(el.dataset.col, 10);
            if (!grid || isNaN(row) || isNaN(col)) return;

            let nextRow = row;
            let nextCol = col;
            if (event.key === 'Enter' || event.key === 'ArrowDown') {
                event.preventDefault();
                nextRow = row + 1;
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                nextRow = Math.max(1, row - 1);
            } else if (event.key === 'ArrowRight') {
                const isNum = el.type === 'number';
                if (!isNum && el.selectionStart !== el.value.length) return;
                event.preventDefault();
                nextCol = col + 1;
            } else if (event.key === 'ArrowLeft') {
                const isNum = el.type === 'number';
                if (!isNum && el.selectionStart !== 0) return;
                event.preventDefault();
                nextCol = Math.max(0, col - 1);
            } else if (event.key === 'Tab') {
                event.preventDefault();
                nextCol = event.shiftKey ? Math.max(0, col - 1) : col + 1;
            } else if (event.key === 'Escape') {
                el.blur();
                return;
            } else {
                return;
            }

            const scope = table || document;
            const target = scope.querySelector(`input[data-row="${nextRow}"][data-col="${nextCol}"]:not([disabled])`);
            if (target) {
                target.focus();
                if (typeof target.select === 'function') target.select();
            }
        }
    };
};
</script>
    <?php
        $__output = ob_get_clean();

        \Livewire\store($this)->push('scripts', $__output, $__scriptKey)
    ?>
<?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/livewire/payroll-workspace.blade.php ENDPATH**/ ?>