<div class="payroll-workspace-root flex-1 flex flex-col min-h-0 min-w-0 bg-slate-100"
     data-active-tab="{{ $activeTab }}"
     x-data="payrollWorkspaceController($wire, @js($isLocked), @js($period->id), @js($activeTab), @js($collabVersions ?? []))"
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

    @php
        $tabPalettes = [
            'absensi' => ['label' => 'Absensi', 'active' => '#0284C7', 'idle' => '#E0F2FE', 'text' => '#0369A1'],
            'borongan' => ['label' => 'Borongan', 'active' => '#D97706', 'idle' => '#FEF3C7', 'text' => '#B45309'],
            'payroll' => ['label' => 'Payroll', 'active' => '#059669', 'idle' => '#D1FAE5', 'text' => '#047857'],
            'thr' => ['label' => 'THR', 'active' => '#7C3AED', 'idle' => '#EDE9FE', 'text' => '#6D28D9'],
        ];
        $activeAccent = $tabPalettes[$activeTab]['active'] ?? '#315E91';
    @endphp

    <!-- 1. ANALISA-STYLE FORMULA BAR + BACKUP SPREADSHEET + AUTOSAVE STATUS -->
    <div class="h-10 bg-white border-b border-slate-200 px-3 flex items-center gap-2 text-xs shrink-0 shadow-2xs formula-bar-container"
         style="border-top: 2px solid {{ $activeAccent }};">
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
        <a href="{{ route('company.workspace', [$period->operationalYear->year, $period->monthlyWorkspace->month]) }}"
           @click.prevent="flushPending(true).then(() => { window.location.href = $el.href; })"
           class="px-2.5 py-1 rounded-lg bg-[#142B4A] hover:bg-[#1D3A63] text-white text-[11px] font-semibold flex items-center gap-1.5 transition-colors shrink-0 shadow-2xs"
           title="Pindah ke Workspace Analisa">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
            </svg>
            <span>Analisa</span>
        </a>

        <a href="{{ route('meal-allowance.workspace', [$period->operationalYear->year, $period->monthlyWorkspace->month]) }}"
           @click.prevent="flushPending(true).then(() => { window.location.href = $el.href; })"
           class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 text-[11px] font-semibold flex items-center gap-1.5 transition-colors shrink-0"
           title="Pindah ke Workspace Uang Makan">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 00-2-2zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
            <span>Uang Makan</span>
        </a>

        <!-- Backup Spreadsheet (.xlsx) -->
        <a href="{{ route('payroll.export', [$period->operationalYear->year, $period->monthlyWorkspace->month]) }}"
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

        @if($activeTab === 'absensi')
            <!-- ===================== SHEET 1: ABSENSI (1:1 EXCEL) ===================== -->
            @php
                $cycleDates = $absensiData['cycle_dates'] ?? [];
                $sum = $absensiData['summary_totals'] ?? [];
                $highlightedSlots = [1, 2, 4, 5, 7, 8, 10, 11, 13, 14, 15, 16, 18, 19, 20, 21];
                $absColCount = 2 + (count($cycleDates) * 5) + 9;
            @endphp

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
                        @foreach($cycleDates as $dayMeta)
                            <col style="width: 58px;"><col style="width: 50px;"><col style="width: 56px;"><col style="width: 64px;"><col style="width: 52px;">
                        @endforeach
                        <col style="width: 74px;"><col style="width: 68px;"><col style="width: 70px;"><col style="width: 70px;"><col style="width: 72px;"><col style="width: 72px;">
                        <col style="width: 82px;"><col style="width: 70px;"><col style="width: 82px;">
                    </colgroup>
                    <thead>
                        @include('livewire.partials.sheet-column-letters', [
                            'columnCount' => $absColCount,
                            'freezeLefts' => [1 => 40, 2 => 84],
                        ])
                        <!-- Row 1: Merged A1:A2, B1:B2, Day Groups C1:G1..EW1:FA1, FB1:FG1 TOTAL, FH1:FH2, FI1:FI2, FJ1:FJ2 -->
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 40px; width: 44px; min-width: 44px; max-width: 44px;"
                                @click="setFormulaBar('A1', 'No')">No</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 84px; width: 116px; min-width: 116px; max-width: 116px;"
                                @click="setFormulaBar('B1', 'Nama')">Nama</th>
                            @foreach($cycleDates as $dIdx => $dayMeta)
                                @php
                                    $isSunday = (bool) ($dayMeta['is_sunday'] ?? false);
                                    $headerBg = $isSunday ? '#FF0000' : (($dIdx % 2 === 0) ? '#E6B9B8' : '#B6DEE8');
                                    $startColIdx = 3 + ($dIdx * 5);
                                    $cStart = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIdx);
                                @endphp
                                <th colspan="5"
                                    style="background-color: {{ $headerBg }};"
                                    class="text-center font-bold"
                                    title="{{ $dayMeta['date'] ?? '' }}"
                                    @click="setFormulaBar('{{ $cStart }}1', '{{ $dayMeta['label'] }}')">
                                    {{ $dayMeta['label'] }}
                                </th>
                            @endforeach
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
                            @foreach($cycleDates as $dIdx => $dayMeta)
                                @php $subBg = ($dIdx % 2 === 0) ? '#E6B9B8' : '#B6DEE8'; @endphp
                                <th style="background-color: {{ $subBg }};" class="text-center font-bold min-w-[56px]">Bongkar</th>
                                <th style="background-color: {{ $subBg }};" class="text-center font-bold min-w-[48px]">Muat</th>
                                <th style="background-color: {{ $subBg }};" class="text-center font-bold min-w-[54px]">Lembur</th>
                                <th style="background-color: {{ $subBg }};" class="text-center font-bold min-w-[62px]">Overtime</th>
                                <th style="background-color: {{ $subBg }}; color: #FF0000;" class="text-center font-bold min-w-[50px]">Absen</th>
                            @endforeach
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[74px]">Bongkar</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[68px]">Muat</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[70px]">Lembur</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[68px]">Overtime</th>
                            <th style="background-color: #CCC1DA; color: #FF0000;" class="text-center font-bold min-w-[72px]">Absen</th>
                            <th style="background-color: #CCC1DA;" class="text-center font-bold min-w-[70px]">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for($slotOrder = 1; $slotOrder <= $maxAbsensiSlot; $slotOrder++)
                            @php
                                $att = $attBySlot->get($slotOrder);
                                $excelRow = $slotOrder + 2; // Rows 3..35
                                $isHighlighted = in_array($slotOrder, $highlightedSlots, true);
                                $rowHeadBg = $isHighlighted ? '#E6B9B8' : '#FFFFFF';
                                $rowTotalBg = $isHighlighted ? '#CCC1DA' : '#FFFFFF';
                                $rowGrandBg = $isHighlighted ? '#FABF8F' : '#FFFFFF';
                                $daysMap = $att ? $att->days->keyBy('day_number') : collect();
                                $empName = $att?->employee?->name ?? '';
                                $employeeId = $att?->employee_id;
                            @endphp
                            <tr wire:key="abs-slot-{{ $slotOrder }}">
                                <th class="sheet-rownum">{{ $excelRow }}</th>
                                <!-- Col A: No -->
                                <td style="background-color: {{ $rowHeadBg }}; left: 40px; width: 44px; min-width: 44px; max-width: 44px;"
                                    class="sheet-freeze text-center font-bold">
                                    {{ $slotOrder }}
                                </td>

                                <!-- Col B: Nama (Editable in place!) -->
                                <td style="background-color: {{ $rowHeadBg }}; left: 84px; width: 116px; min-width: 116px; max-width: 116px;"
                                    class="sheet-freeze p-0 font-bold">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $empName }}"
                                           data-grid="absensi"
                                           data-row="{{ $slotOrder }}"
                                           data-col="0"
                                           @focus="setFormulaBar('B{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'name', value: \$event.target.value }, 'slot_ops_name_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input font-bold text-left">
                                </td>

                                <!-- Cycle Day Columns (Bongkar, Muat, Lembur, Overtime, Absen) -->
                                @foreach($cycleDates as $dIdx => $dayMeta)
                                    @php
                                        $dayNum = (int) $dayMeta['day_number'];
                                        $day = $daysMap->get($dayNum);
                                        $dayBg = $isHighlighted ? (($dIdx % 2 === 0) ? '#E6B9B8' : '#B6DEE8') : '#FFFFFF';
                                        $baseColIdx = 3 + ($dIdx * 5);
                                    @endphp
                                    @foreach(['bongkar', 'muat', 'lembur', 'overtime', 'absen'] as $cIdx => $field)
                                        @php
                                            $val = $day?->{$field};
                                            $gridCol = 1 + ($dIdx * 5) + $cIdx;
                                        @endphp
                                        <td style="background-color: {{ $dayBg }};" class="p-0">
                                            <input type="number"
                                                   min="0"
                                                   {{ $isLocked ? 'disabled' : '' }}
                                                   value="{{ $val !== null ? $val : '' }}"
                                                   data-row="{{ $slotOrder }}"
                                                   data-col="{{ $gridCol }}"
                                                   data-att="{{ $att?->id ?? '' }}"
                                                   data-d="{{ $dayNum }}"
                                                   data-f="{{ $field }}"
                                                   class="ei text-right font-mono {{ $field === 'absen' ? 'text-[#FF0000]' : '' }}">
                                        </td>
                                    @endforeach
                                @endforeach

                                <!-- FB..FG Totals (Formulas) -->
                                @php
                                    $fbFormula = "=SUM(Bongkar Harian Baris {$excelRow})";
                                    $fgFormula = "=(FB{$excelRow}+FC{$excelRow}+FD{$excelRow}+FE{$excelRow})-FF{$excelRow}";
                                    $fjFormula = "=FI{$excelRow}+[1]Absensi!FK{$excelRow}";
                                @endphp
                                <td style="background-color: {{ $rowTotalBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FB{{ $excelRow }}', '{{ $fbFormula }} ({{ $att?->total_bongkar ?? 'kosong' }})')">
                                    {{ $att && $att->total_bongkar !== null ? number_format($att->total_bongkar, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $rowTotalBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FC{{ $excelRow }}', '=SUM(Muat Harian Baris {{ $excelRow }})')">
                                    {{ $att && $att->total_muat !== null ? number_format($att->total_muat, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $rowTotalBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FD{{ $excelRow }}', '=SUM(Lembur Harian Baris {{ $excelRow }})')">
                                    {{ $att && $att->total_lembur !== null ? number_format($att->total_lembur, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $rowTotalBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FE{{ $excelRow }}', '=SUM(Overtime Harian Baris {{ $excelRow }})')">
                                    {{ $att && $att->total_overtime !== null ? number_format($att->total_overtime, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $rowTotalBg }}; color: #FF0000;" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FF{{ $excelRow }}', '=SUM(Absen Harian Baris {{ $excelRow }})')">
                                    {{ $att && $att->total_absen !== null ? number_format($att->total_absen, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $rowTotalBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FG{{ $excelRow }}', '{{ $fgFormula }}')">
                                    {{ $att && $att->net_productivity !== null ? number_format($att->net_productivity, 0, ',', '.') : '' }}
                                </td>

                                <!-- FH: Grand Total -->
                                <td style="background-color: {{ $rowGrandBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('FH{{ $excelRow }}', 'Grand Total Periode')">
                                    {{ $att && $att->net_productivity !== null ? number_format($att->net_productivity, 0, ',', '.') : '' }}
                                </td>

                                <!-- FI: Month (Prior accumulated absen input) -->
                                <td class="bg-white p-0">
                                    <input type="number"
                                           min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $att && $att->previous_accumulated_absen !== null ? $att->previous_accumulated_absen : '' }}"
                                           data-grid="absensi"
                                           data-row="{{ $slotOrder }}"
                                           data-col="{{ 1 + (count($cycleDates) * 5) }}"
                                           @focus="setFormulaBar('FI{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $att
                                                ? "queueChange({ type: 'absensi_prior', attendance_id: {$att->id}, value: \$event.target.value }, 'abs_prior_{$att->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'absensi_prior', value: \$event.target.value }, 'sops_prior_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center font-mono">
                                </td>

                                <!-- FJ: Total Absen (=FI + prior_fk) -->
                                <td class="bg-white excel-cell-formula font-bold text-center font-mono"
                                    @click="setFormulaBar('FJ{{ $excelRow }}', '{{ $fjFormula }}')">
                                    {{ $att && $att->grand_total_absen !== null ? number_format($att->grand_total_absen, 0, ',', '.') : '' }}
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        @php $totExcelRow = $maxAbsensiSlot + 3; @endphp
                        <tr class="bg-white font-bold" style="font-size: 13px;">
                            <th class="sheet-rownum">{{ $totExcelRow }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            @for($dc = 0; $dc < count($cycleDates) * 5; $dc++)
                                <td class="excel-grid-blank"></td>
                            @endfor
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FB{{ $totExcelRow }}', '=SUM(FB3:FB{{ $totExcelRow - 1 }})')">
                                {{ $sum['FB27_total_bongkar'] !== null ? number_format($sum['FB27_total_bongkar'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FC{{ $totExcelRow }}', '=SUM(FC3:FC{{ $totExcelRow - 1 }})')">
                                {{ $sum['FC27_total_muat'] !== null ? number_format($sum['FC27_total_muat'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FD{{ $totExcelRow }}', '=SUM(FD3:FD{{ $totExcelRow - 1 }})')">
                                {{ $sum['FD27_total_lembur'] !== null ? number_format($sum['FD27_total_lembur'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FE{{ $totExcelRow }}', '=SUM(FE3:FE{{ $totExcelRow - 1 }})')">
                                {{ $sum['FE27_total_overtime'] !== null ? number_format($sum['FE27_total_overtime'], 0, ',', '.') : '0' }}
                            </td>
                            <td style="color: #FF0000;" class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FF{{ $totExcelRow }}', '=SUM(FF3:FF{{ $totExcelRow - 1 }})')">
                                {{ $sum['FF27_total_absen'] !== null ? number_format($sum['FF27_total_absen'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('FG{{ $totExcelRow }}', '=SUM(FG3:FG{{ $totExcelRow - 1 }})')">
                                {{ $sum['FG27_total_net_productivity'] !== null ? number_format($sum['FG27_total_net_productivity'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="excel-grid-blank"></td>
                            <td class="excel-grid-blank"></td>
                            <td class="excel-grid-blank"></td>
                        </tr>
                        @for($blankRow = $totExcelRow + 1; $blankRow <= max(44, $totExcelRow + 4); $blankRow++)
                            <tr>
                                <th class="sheet-rownum">{{ $blankRow }}</th>
                                <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                                <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                                @for($cBlank = 3; $cBlank <= $absColCount; $cBlank++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor
                    </tfoot>
                </table>
            </div>

        @elseif($activeTab === 'borongan')
            <!-- ===================== SHEET 2: BORONGAN (1:1 EXCEL) ===================== -->
            @php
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
            @endphp

            <div class="excel-sheet-wrap flex-1 rounded-lg shadow-xs"
                 @focusin="handleCollabFocusIn($event)"
                 @focusout="handleCollabFocusOut($event)">
                <table class="excel-table">
                    <colgroup>
                        <col style="width: 40px; min-width: 40px; max-width: 40px;">
                        <col style="width: 82px; min-width: 82px; max-width: 82px;">
                        <col style="width: 82px; min-width: 82px; max-width: 82px;">
                        @foreach($boronganWorkers as $wName)
                            <col style="width: 72px;"><col style="width: 72px;"><col style="width: 88px;"><col style="width: 72px;"><col style="width: 58px;">
                        @endforeach
                        <col style="width: 72px;"><col style="width: 56px;"><col style="width: 72px;"><col style="width: 56px;"><col style="width: 92px;">
                        @if(!$isLocked)<col style="width: 36px;">@endif
                        @for($ec = 0; $ec < $borExtraCols; $ec++)
                            <col style="width: 96px;">
                        @endfor
                    </colgroup>
                    <thead>
                        @include('livewire.partials.sheet-column-letters', [
                            'columnCount' => $borTotalColCount,
                            'freezeLefts' => [1 => 40, 2 => 122],
                        ])
                        <!-- Row 1: C1 (Red), D1 (Yellow Rate 1650), E1 (Green) -->
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th class="sheet-freeze bg-white excel-grid-blank" style="left: 40px; width: 82px; min-width: 82px; max-width: 82px;"></th>
                            <th class="sheet-freeze bg-white excel-grid-blank" style="left: 122px; width: 82px; min-width: 82px; max-width: 82px;"></th>
                            <th style="background-color: #FF0000;" class="text-center font-bold"></th>
                            <th style="background-color: #FFFF00;" class="p-0 text-center font-bold">
                                <input type="number" step="1" min="0"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       value="{{ (float) $boronganData['trimming_rate_per_kg'] }}"
                                       @focus="setFormulaBar('D1', $event.target.value)"
                                       @input="queueChange({ type: 'period_config', field: 'trimming_rate_per_kg', value: $event.target.value }, 'cfg_trim_rate')"
                                       class="excel-cell-input text-center font-bold font-mono">
                            </th>
                            <th style="background-color: #92D050;" class="text-center font-bold"></th>
                            @for($r1c = 6; $r1c <= $borTotalColCount; $r1c++)
                                <th class="bg-white excel-grid-blank"></th>
                            @endfor
                        </tr>
                        <!-- Row 2: Tanggal | Raw Mtrl | B Har | B Katri | Tika | Total Fillet -->
                        <tr class="sheet-head-2">
                            <th class="sheet-rownum">2</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 40px; width: 82px; min-width: 82px; max-width: 82px;">Tanggal</th>
                            <th rowspan="2" class="sheet-freeze bg-white text-center font-bold align-middle"
                                style="left: 122px; width: 82px; min-width: 82px; max-width: 82px;">Raw Mtrl</th>
                            @foreach($boronganWorkers as $wIdx => $wName)
                                @php $wBg = $workerPalette[$wName] ?? (($wIdx % 2 === 0) ? '#C3D69B' : '#93CEDD'); @endphp
                                <th colspan="5" style="background-color: {{ $wBg }};" class="text-center font-bold">
                                    {{ $wName }}
                                </th>
                            @endforeach
                            <th colspan="4" class="bg-white text-center font-bold">Total Fillet</th>
                            <th rowspan="2" class="bg-white text-center font-bold align-middle">Total Rp</th>
                            @if(!$isLocked)
                                <th rowspan="2" class="bg-white text-center font-bold align-middle"></th>
                            @endif
                            @for($ec = 0; $ec < $borExtraCols; $ec++)
                                <th rowspan="2" class="excel-grid-blank"></th>
                            @endfor
                        </tr>
                        <!-- Row 3: Rm | Hasil | Rp | Average | % ... Bahan | % | Hasil | % -->
                        <tr class="sheet-head-3">
                            <th class="sheet-rownum">3</th>
                            @foreach($boronganWorkers as $wIdx => $wName)
                                @php $wBg = $workerPalette[$wName] ?? (($wIdx % 2 === 0) ? '#C3D69B' : '#93CEDD'); @endphp
                                <th style="background-color: {{ $wBg }};" class="text-center font-bold">Rm</th>
                                <th style="background-color: {{ $wBg }};" class="text-center font-bold">Hasil</th>
                                <th style="background-color: {{ $wBg }};" class="text-center font-bold">Rp</th>
                                <th style="background-color: {{ $wBg }};" class="text-center font-bold">Average</th>
                                <th style="background-color: {{ $wBg }};" class="text-center font-bold">%</th>
                            @endforeach
                            <th class="bg-white text-center font-bold">Bahan</th>
                            <th class="bg-white text-center font-bold">%</th>
                            <th class="bg-white text-center font-bold">Hasil</th>
                            <th class="bg-white text-center font-bold">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for($slotOrder = 1; $slotOrder <= $maxBoronganSlot; $slotOrder++)
                            @php
                                $batch = $batchesBySlot[$slotOrder] ?? null;
                                $itemsByWorker = $batch ? $batch->items->keyBy('worker_name') : collect();
                                $excelRow = $slotOrder + 3; // Rows 4..35
                            @endphp
                            <tr wire:key="bor-slot-{{ $slotOrder }}">
                                <th class="sheet-rownum">{{ $excelRow }}</th>
                                <!-- A: Tanggal -->
                                <td class="sheet-freeze bg-white p-0" style="left: 40px; width: 82px; min-width: 82px; max-width: 82px;">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $batch?->date_label ?? '' }}"
                                           data-grid="borongan"
                                           data-row="{{ $slotOrder }}"
                                           data-col="0"
                                           @focus="setFormulaBar('A{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $batch
                                                ? "queueChange({ type: 'borongan_batch', batch_id: {$batch->id}, field: 'date_label', value: \$event.target.value }, 'bb_lbl_{$batch->id}')"
                                                : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, field: 'date_label', value: \$event.target.value }, 'bs_lbl_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center">
                                </td>

                                <!-- B: Raw Mtrl -->
                                <td class="sheet-freeze bg-white p-0" style="left: 122px; width: 82px; min-width: 82px; max-width: 82px;">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $batch && $batch->raw_material_kg !== null ? (float) $batch->raw_material_kg : '' }}"
                                           data-grid="borongan"
                                           data-row="{{ $slotOrder }}"
                                           data-col="1"
                                           @focus="setFormulaBar('B{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $batch
                                                ? "queueChange({ type: 'borongan_batch', batch_id: {$batch->id}, field: 'raw_material_kg', value: \$event.target.value }, 'bb_rm_{$batch->id}')"
                                                : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, field: 'raw_material_kg', value: \$event.target.value }, 'bs_rm_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- Worker Blocks (Rm | Hasil | Rp | Average | %) -->
                                @foreach($boronganWorkers as $wIdx => $wName)
                                    @php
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
                                    @endphp
                                    <td style="background-color: {{ $wBg }};" class="p-0">
                                        <input type="number" step="0.01" min="0"
                                               {{ $isLocked ? 'disabled' : '' }}
                                               value="{{ $item && $item->raw_material_kg !== null ? (float) $item->raw_material_kg : '' }}"
                                               data-grid="borongan"
                                               data-row="{{ $slotOrder }}"
                                               data-col="{{ $colRmGrid }}"
                                               @focus="setFormulaBar('{{ $cRm . $excelRow }}', $event.target.value)"
                                               @input="{{ $batch
                                                    ? "queueChange({ type: 'borongan_item', batch_id: {$batch->id}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'raw_material_kg', value: \$event.target.value }, 'bi_rm_{$batch->id}_" . md5($wName) . "')"
                                                    : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'item_raw_material_kg', value: \$event.target.value }, 'bs_irm_{$slotOrder}_" . md5($wName) . "')" }}"
                                               @keydown="handleGridKey($event)"
                                               class="excel-cell-input text-right font-mono">
                                    </td>
                                    <td style="background-color: {{ $wBg }};" class="p-0">
                                        <input type="number" step="0.01" min="0"
                                               {{ $isLocked ? 'disabled' : '' }}
                                               value="{{ $item && $item->fillet_yield_kg !== null ? (float) $item->fillet_yield_kg : '' }}"
                                               data-grid="borongan"
                                               data-row="{{ $slotOrder }}"
                                               data-col="{{ $colHsGrid }}"
                                               @focus="setFormulaBar('{{ $cHs . $excelRow }}', $event.target.value)"
                                               @input="{{ $batch
                                                    ? "queueChange({ type: 'borongan_item', batch_id: {$batch->id}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'fillet_yield_kg', value: \$event.target.value }, 'bi_hs_{$batch->id}_" . md5($wName) . "')"
                                                    : "queueChange({ type: 'borongan_slot', slot_order: {$slotOrder}, worker_name: " . \Illuminate\Support\Js::from($wName) . ", field: 'item_fillet_yield_kg', value: \$event.target.value }, 'bs_ihs_{$slotOrder}_" . md5($wName) . "')" }}"
                                               @keydown="handleGridKey($event)"
                                               class="excel-cell-input text-right font-mono">
                                    </td>
                                    <td style="background-color: {{ $wBg }};" class="excel-cell-formula text-right font-mono"
                                        @click="setFormulaBar('{{ $cRp . $excelRow }}', '={{ $cHs . $excelRow }}*D$1')">
                                        {{ $item && $item->wage_rupiah !== null ? number_format((float) $item->wage_rupiah, 0, ',', '.') : '' }}
                                    </td>
                                    <td style="background-color: {{ $wBg }};" class="excel-cell-formula text-right font-mono"
                                        @click="setFormulaBar('{{ $cAv . $excelRow }}', '')">
                                    </td>
                                    <td style="background-color: {{ $wBg }};" class="excel-cell-formula text-right font-mono"
                                        @click="setFormulaBar('{{ $cPct . $excelRow }}', '={{ $cHs . $excelRow }}/{{ $cRm . $excelRow }}%')">
                                        {{ $item && $item->yield_percentage !== null ? number_format((float) $item->yield_percentage, 1, ',', '.') : '' }}
                                    </td>
                                @endforeach

                                <!-- R..V Total Fillet Columns -->
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('R{{ $excelRow }}', '=C{{ $excelRow }}+H{{ $excelRow }}+M{{ $excelRow }}')">
                                    {{ $batch && $batch->total_assigned_bahan_kg !== null ? number_format((float) $batch->total_assigned_bahan_kg, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('S{{ $excelRow }}', '=R{{ $excelRow }}/B{{ $excelRow }}%')">
                                    {{ $batch && $batch->assigned_percentage !== null ? number_format((float) $batch->assigned_percentage, 1, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('T{{ $excelRow }}', '=D{{ $excelRow }}+I{{ $excelRow }}+N{{ $excelRow }}')">
                                    {{ $batch && $batch->total_yield_hasil_kg !== null ? number_format((float) $batch->total_yield_hasil_kg, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono"
                                    @click="setFormulaBar('U{{ $excelRow }}', '=T{{ $excelRow }}/B{{ $excelRow }}%')">
                                    {{ $batch && $batch->yield_percentage !== null ? number_format((float) $batch->yield_percentage, 1, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-center font-mono font-bold"
                                    @click="setFormulaBar('V{{ $excelRow }}', '=D$1*T{{ $excelRow }}')">
                                    {{ $batch && $batch->total_rupiah !== null ? number_format((float) $batch->total_rupiah, 0, ',', '.') : '' }}
                                </td>

                                @if(!$isLocked)
                                    <td class="bg-white text-center p-0">
                                        @if($batch)
                                            <button type="button"
                                                    wire:click="deleteBoronganBatch({{ $batch->id }})"
                                                    wire:confirm="Hapus batch tanggal '{{ $batch->date_label }}'?"
                                                    class="text-rose-500 hover:text-rose-700 font-bold text-xs px-1"
                                                    title="Hapus baris">&times;</button>
                                        @endif
                                    </td>
                                @endif
                                @for($ec = 0; $ec < $borExtraCols; $ec++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor
                    </tbody>

                    <!-- Reconciliation Footer Rows matching Excel Rows 17..21 -->
                    @php
                        $r17 = $maxBoronganSlot + 4;
                        $r18 = $r17 + 1;
                        $r19 = $r17 + 2;
                        $r20 = $r17 + 3;
                        $r21 = $r17 + 4;
                    @endphp
                    <tfoot>
                        <!-- Total -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum">{{ $r17 }}</th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">Total</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            @foreach($boronganWorkers as $wIdx => $wName)
                                @php
                                    $s = $summariesByWorker->get($wName);
                                    $wBg = $workerPalette[$wName] ?? '#FFFFFF';
                                    $baseIdx = 3 + ($wIdx * 5);
                                    $cRm = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseIdx);
                                    $cHs = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseIdx + 1);
                                    $cRp = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($baseIdx + 2);
                                @endphp
                                <td class="bg-white text-right font-mono"
                                    @click="setFormulaBar('{{ $cRm . $r17 }}', '=SUM({{ $cRm }}4:{{ $cRm . ($r17 - 1) }})')">
                                    {{ $s && $s->total_rm_kg !== null ? number_format((float) $s->total_rm_kg, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white text-right font-mono"
                                    @click="setFormulaBar('{{ $cHs . $r17 }}', '=SUM({{ $cHs }}4:{{ $cHs . ($r17 - 1) }})')">
                                    {{ $s && $s->total_hasil_kg !== null ? number_format((float) $s->total_hasil_kg, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white text-right font-mono"
                                    @click="setFormulaBar('{{ $cRp . $r17 }}', '=SUM({{ $cRp }}4:{{ $cRp . ($r17 - 1) }})')">
                                    {{ $s && $s->total_gross_wage !== null ? number_format((float) $s->total_gross_wage, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white"></td>
                                <td style="background-color: {{ $wBg }};" class="text-right font-mono font-normal">
                                    {{ $s && $s->average_yield_percentage !== null ? number_format((float) $s->average_yield_percentage, 1, ',', '.') : '' }}
                                </td>
                            @endforeach
                            @for($bc = 0; $bc < 4; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td class="bg-white text-center font-mono border-t border-black"
                                @click="setFormulaBar('V{{ $r17 }}', '=SUM(V4:V{{ $r17 - 1 }})')">
                                {{ $recon['V17_total_gross_rupiah'] !== null ? number_format((float) $recon['V17_total_gross_rupiah'], 0, ',', '.') : '0' }}
                            </td>
                            @if(!$isLocked)<td class="excel-grid-blank"></td>@endif
                            @for($ec = 0; $ec < $borExtraCols; $ec++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- Pendingan (Editable) -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum">{{ $r18 }}</th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">Pendingan</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            @foreach($boronganWorkers as $wIdx => $wName)
                                @php $s = $summariesByWorker->get($wName); @endphp
                                <td></td>
                                <td></td>
                                <td class="p-0 bg-white">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $s && $s->pending_wage !== null ? (float) $s->pending_wage : '' }}"
                                           @input="queueChange({ type: 'borongan_reconciliation', worker_name: @js($wName), field: 'pending_wage', value: $event.target.value }, 'br_pend_{{ md5($wName) }}')"
                                           class="excel-cell-input text-right font-mono font-bold">
                                </td>
                                <td></td>
                                <td></td>
                            @endforeach
                            @for($bc = 0; $bc < 5 + ($isLocked ? 0 : 1) + $borExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- TOTAL -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum">{{ $r19 }}</th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">TOTAL</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            @foreach($boronganWorkers as $wName)
                                @php $s = $summariesByWorker->get($wName); @endphp
                                <td></td>
                                <td></td>
                                <td class="text-right font-mono">
                                    {{ $s && $s->total_payable_wage !== null ? number_format((float) $s->total_payable_wage, 0, ',', '.') : '' }}
                                </td>
                                <td></td>
                                <td></td>
                            @endforeach
                            <td class="text-right font-mono border-t border-black"
                                @click="setFormulaBar('R{{ $r19 }}', '=(E{{ $r19 }}+J{{ $r19 }}+O{{ $r19 }})/{{ count($boronganWorkers) }}')">
                                {{ $recon['R19_average_worker_payable'] !== null ? number_format((float) $recon['R19_average_worker_payable'], 0, ',', '.') : '0' }}
                            </td>
                            @for($bc = 0; $bc < 4 + ($isLocked ? 0 : 1) + $borExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- Paid (#D99694 salmon/rose entire A..Q row!) -->
                        <tr class="font-bold" style="height: 25px;">
                            <th class="sheet-rownum">{{ $r20 }}</th>
                            <td style="background-color: #D99694; font-size: 15px; left: 40px;" class="sheet-freeze text-left align-middle">Paid</td>
                            <td style="background-color: #D99694; left: 122px;" class="sheet-freeze"></td>
                            @foreach($boronganWorkers as $wName)
                                @php $s = $summariesByWorker->get($wName); @endphp
                                <td colspan="2" style="background-color: #D99694;" class="p-0 text-center">
                                    <select {{ $isLocked ? 'disabled' : '' }}
                                            @change="queueChange({ type: 'borongan_reconciliation', worker_name: @js($wName), field: 'payment_status', value: $event.target.value }, 'br_stat_{{ md5($wName) }}', true)"
                                            class="bg-white/80 text-[10px] font-bold rounded px-1 py-0.5 border border-black/30">
                                        <option value="unpaid" {{ ($s?->payment_status ?? 'unpaid') === 'unpaid' ? 'selected' : '' }}>Belum</option>
                                        <option value="partial" {{ ($s?->payment_status ?? '') === 'partial' ? 'selected' : '' }}>Sebagian</option>
                                        <option value="paid" {{ ($s?->payment_status ?? '') === 'paid' ? 'selected' : '' }}>Lunas</option>
                                    </select>
                                </td>
                                <td style="background-color: #D99694; font-size: 13px;" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $s && $s->paid_wage !== null ? (float) $s->paid_wage : '' }}"
                                           @input="queueChange({ type: 'borongan_reconciliation', worker_name: @js($wName), field: 'paid_wage', value: $event.target.value }, 'br_paid_{{ md5($wName) }}')"
                                           class="excel-cell-input text-right font-mono font-bold">
                                </td>
                                <td style="background-color: #D99694;"></td>
                                <td style="background-color: #D99694;"></td>
                            @endforeach
                            @for($bc = 0; $bc < 4; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td class="bg-white text-center font-mono font-bold"
                                @click="setFormulaBar('V{{ $r20 }}', '=E{{ $r20 }}+J{{ $r20 }}+O{{ $r20 }}')">
                                {{ $recon['V20_total_paid_wage'] !== null ? number_format((float) $recon['V20_total_paid_wage'], 0, ',', '.') : '0' }}
                            </td>
                            @if(!$isLocked)<td class="excel-grid-blank"></td>@endif
                            @for($ec = 0; $ec < $borExtraCols; $ec++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- Selisih -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum">{{ $r21 }}</th>
                            <td class="sheet-freeze bg-white text-left" style="left: 40px;">Selisih</td>
                            <td class="sheet-freeze bg-white" style="left: 122px;"></td>
                            @foreach($boronganWorkers as $wName)
                                @php $s = $summariesByWorker->get($wName); @endphp
                                <td></td>
                                <td></td>
                                <td class="text-right font-mono">
                                    {{ $s && $s->difference_wage !== null ? number_format((float) $s->difference_wage, 0, ',', '.') : '' }}
                                </td>
                                <td></td>
                                <td></td>
                            @endforeach
                            @for($bc = 0; $bc < 5 + ($isLocked ? 0 : 1) + $borExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>
                        @for($blankRow = $r21 + 1; $blankRow <= max(44, $r21 + 4); $blankRow++)
                            <tr>
                                <th class="sheet-rownum">{{ $blankRow }}</th>
                                <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                                <td class="sheet-freeze excel-grid-blank" style="left: 122px;"></td>
                                @for($cBlank = 3; $cBlank <= $borTotalColCount; $cBlank++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor
                    </tfoot>
                </table>
            </div>

        @elseif($activeTab === 'payroll')
            <!-- ===================== SHEET 3: PAYROLL (1:1 EXCEL) ===================== -->
            @php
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
            @endphp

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
                        @for($ec = 0; $ec < $payrollExtraCols; $ec++)
                            <col style="width: 96px;">
                        @endfor
                    </colgroup>
                    <thead>
                        @include('livewire.partials.sheet-column-letters', [
                            'columnCount' => $payrollTotalCols,
                            'freezeLefts' => [1 => 40, 2 => 84, 3 => 200],
                        ])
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
                            <th class="bg-white text-center font-normal text-slate-400" title="L: C/{{ $calDays }} (atau J+500rb untuk Staf)">L</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="M: J/{{ $calDays }}">M</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="N: (J+{{ number_format($dailyFactor,0,',','.') }})/{{ $calDays }}">N</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="O: Catatan Absensi">O</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="P: Gaji Acuan">P</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="Q: Selisih (C-P)">Q</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="R: C/{{ $workDays }}">R</th>
                            <th class="bg-white text-center font-normal text-slate-400" title="S: J/{{ $workDays }}">S</th>
                            <th class="bg-white text-center font-bold">Status</th>
                            @for($ec = 0; $ec < $payrollExtraCols; $ec++)
                                <th class="excel-grid-blank"></th>
                            @endfor
                        </tr>
                    </thead>

                    <tbody>
                        <!-- TOP STAF SECTION: Excel Rows 2..5 (Slots 1..4) -->
                        @for($stafSlot = 1; $stafSlot <= $maxStafSlot; $stafSlot++)
                            @php
                                $rec = $stafRecordsBySlot->get($stafSlot);
                                $excelRow = $stafSlot + 1; // Rows 2..5
                                $empName = $rec?->employee?->name ?? '';
                                $employeeId = $rec?->employee_id;
                                $gridRow = $stafSlot; // grid row 1..4
                            @endphp
                            <tr wire:key="pay-staf-{{ $stafSlot }}">
                                <th class="sheet-rownum">{{ $excelRow }}</th>
                                <!-- A: No -->
                                <td class="sheet-freeze bg-white text-center" style="left: 40px; width: 44px; min-width: 44px; max-width: 44px;">{{ $stafSlot }}</td>
                                <!-- B: Nama -->
                                <td class="sheet-freeze bg-white p-0" style="left: 84px; width: 116px; min-width: 116px; max-width: 116px;">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $empName }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="0"
                                           @focus="setFormulaBar('B{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'name', value: \$event.target.value }, 'sstf_name_{$stafSlot}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input">
                                </td>
                                <!-- C: Salary -->
                                <td class="sheet-freeze bg-white p-0" style="left: 200px; width: 112px; min-width: 112px; max-width: 112px;">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec && $rec->base_salary !== null ? (float) $rec->base_salary : '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="1"
                                           @focus="setFormulaBar('C{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'base_salary', value: \$event.target.value }, 'pr_sal_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'base_salary', value: \$event.target.value }, 'sstf_sal_{$stafSlot}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>
                                <!-- D: Bonus -->
                                <td class="bg-white p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec && $rec->bonus !== null ? (float) $rec->bonus : '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="2"
                                           @focus="setFormulaBar('D{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'bonus', value: \$event.target.value }, 'pr_bon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'bonus', value: \$event.target.value }, 'sstf_bon_{$stafSlot}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>
                                <!-- E..I: Bongkar, Muat, Lembur, Overtime, Absensi -->
                                <td class="bg-white text-right font-mono">{{ $rec && $rec->duty_bongkar !== null ? number_format((float) $rec->duty_bongkar, 0, ',', '.') : '' }}</td>
                                <td class="bg-white text-right font-mono">{{ $rec && $rec->duty_muat !== null ? number_format((float) $rec->duty_muat, 0, ',', '.') : '' }}</td>
                                <td class="bg-white text-right font-mono">{{ $rec && $rec->duty_lembur !== null ? number_format((float) $rec->duty_lembur, 0, ',', '.') : '' }}</td>
                                <td class="bg-white text-right font-mono">{{ $rec && $rec->duty_overtime !== null ? number_format((float) $rec->duty_overtime, 0, ',', '.') : '' }}</td>
                                <td class="bg-white text-right font-mono text-[#FF0000]">{{ $rec && $rec->absence_deduction !== null ? number_format((float) $rec->absence_deduction, 0, ',', '.') : '' }}</td>
                                <!-- J: Total =((SUM(C:H)-I)) -->
                                <td class="bg-white excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('J{{ $excelRow }}', '=((SUM(C{{ $excelRow }}:H{{ $excelRow }})-I{{ $excelRow }}))')">
                                    {{ $rec && $rec->net_salary !== null ? number_format((float) $rec->net_salary, 0, ',', '.') : '' }}
                                </td>
                                <!-- K: Month -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec?->month_note ?? '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="3"
                                           @focus="setFormulaBar('K{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'month_note', value: \$event.target.value }, 'pr_mon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'month_note', value: \$event.target.value }, 'sstf_mon_{$stafSlot}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center">
                                </td>
                                <!-- L: Staff +300000+200000 on rows 2..3 -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('L{{ $excelRow }}', '=J{{ $excelRow }}+300000+200000')">
                                    {{ $rec && $rec->staff_total_salary !== null ? number_format((float) $rec->staff_total_salary, 0, ',', '.') : '' }}
                                </td>
                                <!-- M, N -->
                                <td class="bg-white text-right font-mono"></td>
                                <td class="bg-white text-right font-mono"></td>
                                <!-- O: Note (Excel O5 holds label "Absensi") -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec?->absensi_note ?? ($excelRow === 5 ? 'Absensi' : '') }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="4"
                                           @focus="setFormulaBar('O{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'absensi_note', value: \$event.target.value }, 'pr_onote_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'absensi_note', value: \$event.target.value }, 'sstf_onote_{$stafSlot}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center {{ $excelRow === 5 ? 'font-bold' : '' }}">
                                </td>
                                <!-- P: Reference Salary (Excel P2 is #CCC1DA lavender) -->
                                <td style="background-color: {{ $excelRow === 2 ? '#CCC1DA' : '#FFFFFF' }};" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec && $rec->reference_base_salary !== null ? (float) $rec->reference_base_salary : '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="5"
                                           @focus="setFormulaBar('P{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'reference_base_salary', value: \$event.target.value }, 'pr_ref_{$rec->id}')"
                                                : "queueChange({ type: 'slot_staf', slot_order: {$stafSlot}, field: 'reference_base_salary', value: \$event.target.value }, 'sstf_ref_{$stafSlot}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>
                                <!-- Q: =C-P -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('Q{{ $excelRow }}', '=C{{ $excelRow }}-P{{ $excelRow }}')">
                                    {{ $rec && $rec->salary_variance !== null ? number_format((float) $rec->salary_variance, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white"></td>
                                <td class="bg-white"></td>
                                <!-- T: Payment Status -->
                                <td class="bg-white p-0 text-center">
                                    @if($rec)
                                        <select {{ $isLocked ? 'disabled' : '' }}
                                                @change="queueChange({ type: 'payroll_record', record_id: {{ $rec->id }}, field: 'payment_status', value: $event.target.value }, 'pr_pay_{{ $rec->id }}', true)"
                                                class="text-[11px] font-bold px-1 py-0.5 rounded {{ $rec->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($rec->payment_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                            <option value="unpaid" {{ $rec->payment_status === 'unpaid' ? 'selected' : '' }}>Belum</option>
                                            <option value="pending" {{ $rec->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="paid" {{ $rec->payment_status === 'paid' ? 'selected' : '' }}>Lunas</option>
                                        </select>
                                    @endif
                                </td>
                                @for($ec = 0; $ec < $payrollExtraCols; $ec++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor

                        <!-- MAIN OPERATIONAL SECTION: Rows 6..40 (Slots 1..35) -->
                        @for($slotOrder = 1; $slotOrder <= $maxPayrollOpsSlot; $slotOrder++)
                            @php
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
                            @endphp
                            <tr wire:key="pay-ops-{{ $slotOrder }}">
                                <th class="sheet-rownum">{{ $excelRow }}</th>
                                <!-- A: No (1..35) -->
                                <td style="background-color: {{ $mainBg }}; left: 40px; width: 44px; min-width: 44px; max-width: 44px;" class="sheet-freeze text-center font-bold">
                                    {{ $slotOrder }}
                                </td>

                                <!-- B: Nama (=Absensi!B{r}, editable!) -->
                                <td style="background-color: {{ $bcpBg }}; left: 84px; width: 116px; min-width: 116px; max-width: 116px;" class="sheet-freeze p-0 font-bold">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $empName }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="0"
                                           @focus="setFormulaBar('B{{ $excelRow }}', '=Absensi!B{{ $slotOrder + 2 }} ({{ $empName ?: 'kosong' }})')"
                                           @input="{{ $employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'name', value: \$event.target.value }, 'slot_ops_name_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input font-bold">
                                </td>

                                <!-- C: Salary -->
                                <td style="background-color: {{ $bcpBg }}; left: 200px; width: 112px; min-width: 112px; max-width: 112px;" class="sheet-freeze p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec && $rec->base_salary !== null ? (float) $rec->base_salary : '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="1"
                                           @focus="setFormulaBar('C{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'base_salary', value: \$event.target.value }, 'pr_sal_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_base_salary', value: \$event.target.value }, 'sops_sal_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- D: Bonus -->
                                <td style="background-color: {{ $mainBg }};" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec && $rec->bonus !== null ? (float) $rec->bonus : '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="2"
                                           @focus="setFormulaBar('D{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'bonus', value: \$event.target.value }, 'pr_bon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_bonus', value: \$event.target.value }, 'sops_bon_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- E..I: Linked from Absensi!FB..FF -->
                                <td style="background-color: {{ $mainBg }};" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('E{{ $excelRow }}', '=Absensi!FB{{ $slotOrder + 2 }}')">
                                    {{ $rec && $rec->duty_bongkar !== null ? number_format((float) $rec->duty_bongkar, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $mainBg }};" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('F{{ $excelRow }}', '=Absensi!FC{{ $slotOrder + 2 }}')">
                                    {{ $rec && $rec->duty_muat !== null ? number_format((float) $rec->duty_muat, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $mainBg }};" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('G{{ $excelRow }}', '=Absensi!FD{{ $slotOrder + 2 }}')">
                                    {{ $rec && $rec->duty_lembur !== null ? number_format((float) $rec->duty_lembur, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $mainBg }};" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('H{{ $excelRow }}', '=Absensi!FE{{ $slotOrder + 2 }}')">
                                    {{ $rec && $rec->duty_overtime !== null ? number_format((float) $rec->duty_overtime, 0, ',', '.') : '' }}
                                </td>
                                <td style="background-color: {{ $mainBg }}; color: #FF0000;" class="excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('I{{ $excelRow }}', '=Absensi!FF{{ $slotOrder + 2 }}')">
                                    {{ $rec && $rec->absence_deduction !== null ? number_format((float) $rec->absence_deduction, 0, ',', '.') : '' }}
                                </td>

                                <!-- J: Total =((SUM(C:H)-I)) -->
                                <td style="background-color: {{ $mainBg }};" class="excel-cell-formula font-bold text-right font-mono"
                                    @click="setFormulaBar('J{{ $excelRow }}', '=((SUM(C{{ $excelRow }}:H{{ $excelRow }})-I{{ $excelRow }}))')">
                                    {{ $rec && $rec->net_salary !== null ? number_format((float) $rec->net_salary, 0, ',', '.') : '' }}
                                </td>

                                <!-- K: Month -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec?->month_note ?? '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="3"
                                           @focus="setFormulaBar('K{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'month_note', value: \$event.target.value }, 'pr_mon_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_month_note', value: \$event.target.value }, 'sops_mon_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center">
                                </td>

                                <!-- L, M, N: /calendarDays -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('L{{ $excelRow }}', '=C{{ $excelRow }}/{{ $calDays }}')">
                                    {{ $rec && $rec->rate_per_calendar_day !== null ? number_format((float) $rec->rate_per_calendar_day, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('M{{ $excelRow }}', '=J{{ $excelRow }}/{{ $calDays }}')">
                                    {{ $rec && $rec->rate_per_calendar_day_net !== null ? number_format((float) $rec->rate_per_calendar_day_net, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('N{{ $excelRow }}', '=(J{{ $excelRow }}+{{ (int) $dailyFactor }})/{{ $calDays }}')">
                                    {{ $rec && $rec->adjusted_daily_rate !== null ? number_format((float) $rec->adjusted_daily_rate, 0, ',', '.') : '' }}
                                </td>

                                <!-- O: Absensi note -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec?->absensi_note ?? '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="4"
                                           @focus="setFormulaBar('O{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'absensi_note', value: \$event.target.value }, 'pr_onote_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_absensi_note', value: \$event.target.value }, 'sops_onote_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center font-bold">
                                </td>

                                <!-- P: Reference Salary -->
                                <td style="background-color: {{ $bcpBg }};" class="p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $rec && $rec->reference_base_salary !== null ? (float) $rec->reference_base_salary : '' }}"
                                           data-grid="payroll"
                                           data-row="{{ $gridRow }}"
                                           data-col="5"
                                           @focus="setFormulaBar('P{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $rec
                                                ? "queueChange({ type: 'payroll_record', record_id: {$rec->id}, field: 'reference_base_salary', value: \$event.target.value }, 'pr_ref_{$rec->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'payroll_reference_base_salary', value: \$event.target.value }, 'sops_ref_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- Q: =C-P -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('Q{{ $excelRow }}', '=C{{ $excelRow }}-P{{ $excelRow }}')">
                                    {{ $rec && $rec->salary_variance !== null ? number_format((float) $rec->salary_variance, 0, ',', '.') : '' }}
                                </td>

                                <!-- R, S: /workDays -->
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('R{{ $excelRow }}', '=C{{ $excelRow }}/{{ $workDays }}')">
                                    {{ $rec && $rec->rate_per_work_day !== null ? number_format((float) $rec->rate_per_work_day, 0, ',', '.') : '' }}
                                </td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('S{{ $excelRow }}', '=J{{ $excelRow }}/{{ $workDays }}')">
                                    {{ $rec && $rec->rate_per_work_day_net !== null ? number_format((float) $rec->rate_per_work_day_net, 0, ',', '.') : '' }}
                                </td>

                                <!-- T: Payment Status -->
                                <td class="bg-white p-0 text-center">
                                    @if($rec)
                                        <select {{ $isLocked ? 'disabled' : '' }}
                                                @change="queueChange({ type: 'payroll_record', record_id: {{ $rec->id }}, field: 'payment_status', value: $event.target.value }, 'pr_pay_{{ $rec->id }}', true)"
                                                class="text-[11px] font-bold px-1 py-0.5 rounded {{ $rec->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($rec->payment_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                            <option value="unpaid" {{ $rec->payment_status === 'unpaid' ? 'selected' : '' }}>Belum</option>
                                            <option value="pending" {{ $rec->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="paid" {{ $rec->payment_status === 'paid' ? 'selected' : '' }}>Lunas</option>
                                        </select>
                                    @endif
                                </td>
                                @for($ec = 0; $ec < $payrollExtraCols; $ec++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor

                        <!-- ROW 30 EQUIVALENT: MASTER TOTALS ROW (Row 41 when 35 Ops slots) -->
                        @php $r30 = $maxStafSlot + $maxPayrollOpsSlot + 2; @endphp
                        <tr>
                            <th class="sheet-rownum">{{ $r30 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td style="background-color: #CCC1DA; left: 200px;" class="sheet-freeze excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('C{{ $r30 }}', '=SUM(C2:C{{ $r30 - 1 }})')">
                                {{ $regTotals['C30_base_salary'] !== null ? number_format((float) $regTotals['C30_base_salary'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="bg-white excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('D{{ $r30 }}', '=SUM(D6:D{{ $r30 - 1 }})')">
                                {{ $regTotals['D30_bonus'] !== null ? number_format((float) $regTotals['D30_bonus'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="bg-white excel-cell-formula text-right font-mono">{{ $regTotals['E30_bongkar'] !== null ? number_format((float) $regTotals['E30_bongkar'], 0, ',', '.') : '0' }}</td>
                            <td class="bg-white excel-cell-formula text-right font-mono">{{ $regTotals['F30_muat'] !== null ? number_format((float) $regTotals['F30_muat'], 0, ',', '.') : '0' }}</td>
                            <td class="bg-white excel-cell-formula text-right font-mono">{{ $regTotals['G30_lembur'] !== null ? number_format((float) $regTotals['G30_lembur'], 0, ',', '.') : '0' }}</td>
                            <td class="bg-white excel-cell-formula text-right font-mono">{{ $regTotals['H30_overtime'] !== null ? number_format((float) $regTotals['H30_overtime'], 0, ',', '.') : '0' }}</td>
                            <td style="color: #FF0000;" class="bg-white excel-cell-formula font-bold text-right font-mono">{{ $regTotals['I30_absensi'] !== null ? number_format((float) $regTotals['I30_absensi'], 0, ',', '.') : '0' }}</td>
                            <td style="background-color: #B6DEE8; font-size: 13px;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('J{{ $r30 }}', '=SUM(J2:J{{ $r30 - 1 }})')">
                                {{ $regTotals['J30_net_payroll'] !== null ? number_format((float) $regTotals['J30_net_payroll'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="excel-grid-blank"></td>
                            <td class="bg-white excel-cell-formula text-right font-mono"></td>
                            @for($bc = 0; $bc < 3; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td style="background-color: #CCC1DA;" class="excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('P{{ $r30 }}', '=SUM(P2:P{{ $r30 - 1 }})')">
                                {{ $regTotals['P30_reference_base'] !== null ? number_format((float) $regTotals['P30_reference_base'], 0, ',', '.') : '0' }}
                            </td>
                            <td style="background-color: #CCC1DA;" class="excel-cell-formula text-right font-mono"
                                @click="setFormulaBar('Q{{ $r30 }}', '=SUM(Q2:Q{{ $r30 - 1 }})')">
                                {{ $regTotals['Q30_salary_variance'] !== null ? number_format((float) $regTotals['Q30_salary_variance'], 0, ',', '.') : '0' }}
                            </td>
                            @for($bc = 0; $bc < 3 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROW 31 EQUIVALENT: Payroll Target (#92D050) -->
                        <tr>
                            <th class="sheet-rownum">{{ $r30 + 1 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            @for($bc = 0; $bc < 5; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td style="background-color: #92D050;" class="font-bold border-t border-black">Target</td>
                            <td style="background-color: #92D050;" class="p-0 border-t border-black">
                                <input type="number" step="1000" min="0"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       value="{{ (float) ($totals['payroll_budget_target'] ?? 50000000) }}"
                                       @focus="setFormulaBar('J{{ $r30 + 1 }}', $event.target.value)"
                                       @input="queueChange({ type: 'period_config', field: 'payroll_target_budget', value: $event.target.value }, 'cfg_pay_target')"
                                       class="excel-cell-input text-right font-mono font-bold">
                            </td>
                            @for($bc = 0; $bc < 10 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROW 32 EQUIVALENT: Borongan Trimming title + Payroll Selisih (#FCD5B6) -->
                        <tr>
                            <th class="sheet-rownum">{{ $r30 + 2 }}</th>
                            <td class="sheet-freeze excel-grid-blank font-bold text-left" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank font-bold text-left text-[11.5px]" style="left: 84px;">Borongan Trimming</td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            @for($bc = 0; $bc < 5; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td style="background-color: #FCD5B6;" class="font-bold">Selisih</td>
                            <td style="background-color: #FCD5B6;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('J{{ $r30 + 2 }}', '=J{{ $r30 + 1 }}-J{{ $r30 }}')">
                                {{ $totals['payroll_budget_variance'] !== null ? number_format((float) $totals['payroll_budget_variance'], 0, ',', '.') : number_format((float) ($totals['payroll_budget_target'] ?? 50000000), 0, ',', '.') }}
                            </td>
                            @for($bc = 0; $bc < 10 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROW 33 EQUIVALENT: Borongan Trimming Table Header -->
                        <tr class="font-bold bg-white">
                            <th class="sheet-rownum">{{ $r30 + 3 }}</th>
                            <td class="sheet-freeze bg-white text-center border-t border-black" style="left: 40px;">No</td>
                            <td class="sheet-freeze bg-white text-center border-t border-black" style="left: 84px;">Nama</td>
                            <td class="sheet-freeze bg-white text-center border-t border-black" style="left: 200px;">Hasil Kg</td>
                            <td class="text-center border-t border-black">Rupiah</td>
                            <td class="text-center border-t border-black">Pend</td>
                            <td class="text-center border-t border-black">Total</td>
                            @for($bc = 0; $bc < 14 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROWS 34..36 EQUIVALENT: b Katri, b Har, Tika -->
                        @php
                            $borPaidExcelRow = $maxBoronganSlot + 7;
                            $trimmingOrder = [
                                ['no' => 1, 'label' => 'b Katri', 'bor_cell' => 'J' . $borPaidExcelRow],
                                ['no' => 2, 'label' => 'b Har', 'bor_cell' => 'E' . $borPaidExcelRow],
                                ['no' => 3, 'label' => 'Tika', 'bor_cell' => 'O' . $borPaidExcelRow],
                            ];
                        @endphp
                        @foreach($trimmingOrder as $tIdx => $tRow)
                            @php
                                $bSum = $boronganByLower->get(strtolower($tRow['label']));
                                $paidVal = $bSum?->paid_wage;
                            @endphp
                            <tr>
                                <th class="sheet-rownum">{{ $r30 + 4 + $tIdx }}</th>
                                <td class="sheet-freeze bg-white text-center" style="left: 40px;">{{ $tRow['no'] }}</td>
                                <td class="sheet-freeze bg-white" style="left: 84px;">{{ $bSum?->worker_name ?? $tRow['label'] }}</td>
                                <td class="sheet-freeze bg-white text-right font-mono" style="left: 200px;">{{ $bSum && $bSum->total_hasil_kg !== null ? number_format((float) $bSum->total_hasil_kg, 2, ',', '.') : '' }}</td>
                                <td class="bg-white excel-cell-formula text-right font-mono"
                                    @click="setFormulaBar('D{{ $r30 + 4 + $tIdx }}', '=Borongan!{{ $tRow['bor_cell'] }}')">
                                    {{ $paidVal !== null ? number_format((float) $paidVal, 0, ',', '.') : '0' }}
                                </td>
                                <td class="bg-white text-right font-mono">{{ $bSum && $bSum->pending_wage !== null ? number_format((float) $bSum->pending_wage, 0, ',', '.') : '' }}</td>
                                <td class="bg-white excel-cell-formula text-right font-mono">
                                    {{ $paidVal !== null ? number_format((float) $paidVal, 0, ',', '.') : '0' }}
                                </td>
                                @for($bc = 0; $bc < 14 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                            </tr>
                        @endforeach

                        <!-- ROW 37 EQUIVALENT: Borongan Subtotal F37 (#B6DEE8) -->
                        <tr>
                            <th class="sheet-rownum">{{ $r30 + 7 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <td colspan="2" style="background-color: #B6DEE8;" class="text-center font-bold"></td>
                            <td style="background-color: #B6DEE8; font-size: 13px;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('F{{ $r30 + 7 }}', '=SUM(F{{ $r30 + 4 }}:F{{ $r30 + 6 }})')">
                                {{ $totals['total_trimming_paid'] !== null ? number_format((float) $totals['total_trimming_paid'], 0, ',', '.') : '0' }}
                            </td>
                            @for($bc = 0; $bc < 14 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROW 38 EQUIVALENT: Trimming Target + OVERALL TOTAL (#FFFF00 Yellow Bahnschrift 16pt) -->
                        <tr>
                            <th class="sheet-rownum">{{ $r30 + 8 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <td class="excel-grid-blank"></td>
                            <td style="background-color: #92D050;" class="font-bold border-t border-black">Target</td>
                            <td style="background-color: #92D050;" class="p-0 border-t border-black">
                                <input type="number" step="1000" min="0"
                                       {{ $isLocked ? 'disabled' : '' }}
                                       value="{{ (float) ($totals['trimming_budget_target'] ?? 10000000) }}"
                                       @focus="setFormulaBar('F{{ $r30 + 8 }}', $event.target.value)"
                                       @input="queueChange({ type: 'period_config', field: 'trimming_target_budget', value: $event.target.value }, 'cfg_trim_target')"
                                       class="excel-cell-input text-right font-mono font-bold">
                            </td>
                            <td class="excel-grid-blank"></td>
                            <td colspan="2" style="background-color: #FFFF00;" class="excel-bahnschrift text-center border-t border-black">
                                Total
                            </td>
                            <td colspan="2" style="background-color: #FFFF00;" class="excel-bahnschrift excel-cell-formula text-center border-t border-black font-mono"
                                @click="setFormulaBar('J{{ $r30 + 8 }}', '=J{{ $r30 }}+F{{ $r30 + 7 }}')">
                                {{ $totals['overall_payroll_total'] !== null ? number_format((float) $totals['overall_payroll_total'], 0, ',', '.') : '0' }}
                            </td>
                            <td class="bg-white excel-cell-formula text-right font-mono border-t border-black"
                                @click="setFormulaBar('L{{ $r30 + 8 }}', '=J{{ $r30 + 8 }}')">
                                {{ $totals['overall_payroll_total'] !== null ? number_format((float) $totals['overall_payroll_total'], 0, ',', '.') : '0' }}
                            </td>
                            @for($bc = 0; $bc < 8 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROW 39 EQUIVALENT: Trimming Selisih + OVERALL TARGET (#92D050 Green Bahnschrift 16pt) -->
                        <tr>
                            <th class="sheet-rownum">{{ $r30 + 9 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            <td class="excel-grid-blank"></td>
                            <td style="background-color: #FCD5B6;" class="font-bold">Selisih</td>
                            <td style="background-color: #FCD5B6;" class="excel-cell-formula font-bold text-right font-mono"
                                @click="setFormulaBar('F{{ $r30 + 9 }}', '=F{{ $r30 + 8 }}-F{{ $r30 + 7 }}')">
                                {{ $totals['trimming_budget_variance'] !== null ? number_format((float) $totals['trimming_budget_variance'], 0, ',', '.') : number_format((float) ($totals['trimming_budget_target'] ?? 10000000), 0, ',', '.') }}
                            </td>
                            <td class="excel-grid-blank"></td>
                            <td colspan="2" style="background-color: #92D050;" class="excel-bahnschrift text-center">
                                Target
                            </td>
                            <td colspan="2" style="background-color: #92D050;" class="excel-bahnschrift excel-cell-formula text-center font-mono"
                                @click="setFormulaBar('J{{ $r30 + 9 }}', '=F{{ $r30 + 8 }}+J{{ $r30 + 1 }}')">
                                {{ $totals['overall_budget_target'] !== null ? number_format((float) $totals['overall_budget_target'], 0, ',', '.') : '60.000.000' }}
                            </td>
                            @for($bc = 0; $bc < 9 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>

                        <!-- ROW 40 EQUIVALENT: OVERALL SELISIH (#FCD5B6 Apricot Bahnschrift 16pt) -->
                        <tr>
                            <th class="sheet-rownum">{{ $r30 + 10 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 84px;"></td>
                            <td class="sheet-freeze excel-grid-blank" style="left: 200px;"></td>
                            @for($bc = 0; $bc < 4; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td colspan="2" style="background-color: #FCD5B6;" class="excel-bahnschrift text-center">
                                Selisih
                            </td>
                            <td colspan="2" style="background-color: #FCD5B6;" class="excel-bahnschrift excel-cell-formula text-center font-mono"
                                @click="setFormulaBar('J{{ $r30 + 10 }}', '=J{{ $r30 + 9 }}-J{{ $r30 + 8 }}')">
                                {{ $totals['overall_budget_variance'] !== null ? number_format((float) $totals['overall_budget_variance'], 0, ',', '.') : number_format((float) ($totals['overall_budget_target'] ?? 60000000), 0, ',', '.') }}
                            </td>
                            @for($bc = 0; $bc < 9 + $payrollExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>
                    </tbody>
                </table>
            </div>

        @elseif($activeTab === 'thr')
            <!-- ===================== SHEET 4: THR (1:1 EXCEL + FULL ANALISA GRID) ===================== -->
            @php
                $thrRowEnd = $maxThrSlot + 1;
                $thrTotalCols = 26;
                $thrExtraCols = $thrTotalCols - 7;
            @endphp
            <div class="excel-sheet-wrap flex-1 rounded-lg shadow-xs"
                 @focusin="handleCollabFocusIn($event)"
                 @focusout="handleCollabFocusOut($event)">
                <table class="excel-table">
                    <colgroup>
                        <col style="width: 40px; min-width: 40px; max-width: 40px;">
                        <col style="width: 48px; min-width: 48px; max-width: 48px;">
                        <col style="width: 150px;"><col style="width: 124px;"><col style="width: 104px;"><col style="width: 134px;"><col style="width: 120px;"><col style="width: 190px;">
                        @for($ec = 0; $ec < $thrExtraCols; $ec++)
                            <col style="width: 96px;">
                        @endfor
                    </colgroup>
                    <thead>
                        @include('livewire.partials.sheet-column-letters', [
                            'columnCount' => $thrTotalCols,
                            'freezeLefts' => [1 => 40],
                        ])
                        <tr class="sheet-head">
                            <th class="sheet-rownum">1</th>
                            <th class="sheet-freeze bg-white text-center font-bold" style="left: 40px; width: 48px; min-width: 48px; max-width: 48px;">N0</th>
                            <th class="bg-white text-center font-bold">Nama</th>
                            <th class="bg-white text-center font-bold">Salary</th>
                            <th class="bg-white text-center font-bold">Month</th>
                            <th class="bg-white text-center font-bold">THR</th>
                            <th class="bg-white text-center font-bold">Status Bayar</th>
                            <th class="bg-white text-center font-bold">Catatan</th>
                            @for($ec = 0; $ec < $thrExtraCols; $ec++)
                                <th class="excel-grid-blank"></th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @for($slotOrder = 1; $slotOrder <= $maxThrSlot; $slotOrder++)
                            @php
                                $thr = $thrBySlot->get($slotOrder);
                                $excelRow = $slotOrder + 1; // Rows 2..36
                                $empName = $thr?->employee?->name ?? '';
                                $employeeId = $thr?->employee_id;
                            @endphp
                            <tr wire:key="thr-slot-{{ $slotOrder }}">
                                <th class="sheet-rownum">{{ $excelRow }}</th>
                                <!-- A: N0 (only Col A frozen horizontally on THR) -->
                                <td class="sheet-freeze bg-white text-center {{ $slotOrder >= 4 ? 'font-bold' : '' }}" style="left: 40px; width: 48px; min-width: 48px; max-width: 48px;">
                                    {{ $slotOrder }}
                                </td>

                                <!-- B: Nama -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $empName }}"
                                           data-grid="thr"
                                           data-row="{{ $slotOrder }}"
                                           data-col="0"
                                           @focus="setFormulaBar('B{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $employeeId
                                                ? "queueChange({ type: 'employee_name', employee_id: {$employeeId}, value: \$event.target.value }, 'emp_name_{$employeeId}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'name', value: \$event.target.value }, 'slot_ops_name_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input">
                                </td>

                                <!-- C: Salary -->
                                <td class="bg-white p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $thr && $thr->base_salary !== null ? (float) $thr->base_salary : '' }}"
                                           data-grid="thr"
                                           data-row="{{ $slotOrder }}"
                                           data-col="1"
                                           @focus="setFormulaBar('C{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'base_salary', value: \$event.target.value }, 'thr_sal_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_base_salary', value: \$event.target.value }, 'sthr_sal_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono">
                                </td>

                                <!-- D: Month -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $thr?->month_note ?? ($thr && $thr->service_months !== null ? $thr->service_months : '') }}"
                                           data-grid="thr"
                                           data-row="{{ $slotOrder }}"
                                           data-col="2"
                                           @focus="setFormulaBar('D{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'month_note', value: \$event.target.value }, 'thr_mon_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_month_note', value: \$event.target.value }, 'sthr_mon_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-center font-mono">
                                </td>

                                <!-- E: THR -->
                                <td class="bg-white p-0">
                                    <input type="number" step="0.01" min="0"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $thr && $thr->thr_amount !== null ? (float) $thr->thr_amount : '' }}"
                                           data-grid="thr"
                                           data-row="{{ $slotOrder }}"
                                           data-col="3"
                                           @focus="setFormulaBar('E{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'thr_amount', value: \$event.target.value }, 'thr_amt_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_thr_amount', value: \$event.target.value }, 'sthr_amt_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input text-right font-mono font-bold">
                                </td>

                                <!-- F: Payment Status -->
                                <td class="bg-white p-0 text-center">
                                    @if($thr)
                                        <select {{ $isLocked ? 'disabled' : '' }}
                                                @change="queueChange({ type: 'thr_record', thr_id: {{ $thr->id }}, field: 'payment_status', value: $event.target.value }, 'thr_pay_{{ $thr->id }}', true)"
                                                class="text-[11px] font-bold px-1 py-0.5 rounded {{ $thr->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($thr->payment_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                            <option value="unpaid" {{ $thr->payment_status === 'unpaid' ? 'selected' : '' }}>Belum</option>
                                            <option value="pending" {{ $thr->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="paid" {{ $thr->payment_status === 'paid' ? 'selected' : '' }}>Lunas</option>
                                        </select>
                                    @endif
                                </td>

                                <!-- G: Notes -->
                                <td class="bg-white p-0">
                                    <input type="text"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           value="{{ $thr?->notes ?? '' }}"
                                           data-grid="thr"
                                           data-row="{{ $slotOrder }}"
                                           data-col="4"
                                           @focus="setFormulaBar('G{{ $excelRow }}', $event.target.value)"
                                           @input="{{ $thr
                                                ? "queueChange({ type: 'thr_record', thr_id: {$thr->id}, field: 'notes', value: \$event.target.value }, 'thr_note_{$thr->id}')"
                                                : "queueChange({ type: 'slot_ops', slot_order: {$slotOrder}, field: 'thr_notes', value: \$event.target.value }, 'sthr_note_{$slotOrder}')" }}"
                                           @keydown="handleGridKey($event)"
                                           class="excel-cell-input">
                                </td>
                                @for($ec = 0; $ec < $thrExtraCols; $ec++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="sheet-rownum">{{ $thrRowEnd + 1 }}</th>
                            <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                            @for($bc = 0; $bc < 3; $bc++)<td class="excel-grid-blank"></td>@endfor
                            <td style="font-size: 13px;" class="bg-white excel-cell-formula font-bold text-right font-mono border-t border-black"
                                @click="setFormulaBar('E{{ $thrRowEnd + 1 }}', '=SUM(E2:E{{ $thrRowEnd }})')">
                                {{ $thrData['E26_total_thr'] !== null ? number_format((float) $thrData['E26_total_thr'], 0, ',', '.') : '0' }}
                            </td>
                            @for($bc = 0; $bc < 2 + $thrExtraCols; $bc++)<td class="excel-grid-blank"></td>@endfor
                        </tr>
                        @for($blankRow = $thrRowEnd + 2; $blankRow <= max(44, $thrRowEnd + 8); $blankRow++)
                            <tr>
                                <th class="sheet-rownum">{{ $blankRow }}</th>
                                <td class="sheet-freeze excel-grid-blank" style="left: 40px;"></td>
                                @for($cBlank = 2; $cBlank <= $thrTotalCols; $cBlank++)
                                    <td class="excel-grid-blank"></td>
                                @endfor
                            </tr>
                        @endfor
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <!-- 3. ANALISA-STYLE BOTTOM SHEET TABS BAR (WARNA BERBEDA PER LEMBAR, TANPA TEKS KANAN BAWAH) -->
    <div class="relative z-[60] h-10 bg-slate-100 border-t border-slate-200 px-3 sm:px-4 flex items-center justify-between text-xs bottom-tabs shrink-0 select-none">
        <div class="flex items-center space-x-1 overflow-x-auto py-1 min-w-0 flex-1">
            @foreach($tabPalettes as $tabKey => $tabCfg)
                @php
                    $isCurrentTab = $activeTab === $tabKey;
                    $tabStyle = $isCurrentTab
                        ? "background-color: {$tabCfg['active']}; color: #ffffff; border-color: {$tabCfg['active']};"
                        : "background-color: {$tabCfg['idle']}; color: {$tabCfg['text']}; border-color: {$tabCfg['active']};";
                @endphp
                <button type="button"
                        @click="flushPending(true).then(() => switchCollabTab('{{ $tabKey }}'))"
                        style="{{ $tabStyle }}"
                        class="px-3 py-1 rounded-t-lg border font-medium transition-all flex items-center gap-1.5 whitespace-nowrap {{ $isCurrentTab ? 'shadow-2xs font-bold' : '' }}">
                    <span>{{ $tabCfg['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- MODAL 1: PILIH & KELOLA KARYAWAN MASTER -->
    @if($showEmployeeModal)
        @teleport('body')
            <div class="fixed inset-0 z-[1000] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs" wire:click="$set('showEmployeeModal', false)"></div>
                <div class="min-h-full flex items-center justify-center p-4">
                    <div class="relative z-10 w-full max-w-4xl rounded-2xl bg-white border border-[#DCE3EC] shadow-2xl overflow-hidden" @click.stop>
                    <div class="px-6 py-4 border-b border-[#E5EAF0] flex items-center justify-between bg-[#F5F7FA]">
                        <div>
                            <h3 class="text-base font-extrabold text-[#263445]">Pilih &amp; Kelola Master Karyawan</h3>
                            <p class="text-xs text-[#7B8794]">Pilih karyawan aktif untuk periode {{ $period->monthlyWorkspace->name }} {{ $period->operationalYear->year }} atau tambah/edit data master.</p>
                        </div>
                        <button type="button" wire:click="$set('showEmployeeModal', false)" class="text-slate-400 hover:text-slate-600 text-xl font-bold px-2">&times;</button>
                    </div>

                    <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6 max-h-[75vh] overflow-y-auto">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-[#263445]">Daftar Karyawan Master ({{ $masterEmployees->count() }})</h4>
                                <button type="button" wire:click="assignSelectedEmployees"
                                        class="px-3.5 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                                    Tetapkan Terpilih ke Bulan Ini
                                </button>
                            </div>

                            <div class="border border-[#E5EAF0] rounded-xl divide-y divide-[#E5EAF0] max-h-80 overflow-y-auto">
                                @forelse($masterEmployees as $emp)
                                    <div class="p-3 flex items-center justify-between gap-2 hover:bg-slate-50">
                                        <label class="flex items-center gap-2.5 flex-1 min-w-0 cursor-pointer">
                                            <input type="checkbox" value="{{ $emp->id }}" wire:model="selectedEmployeeIds"
                                                   {{ !$emp->is_active ? 'disabled' : '' }}
                                                   class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-[#263445] truncate">
                                                    {{ $emp->name }}
                                                    @if(!$emp->is_active)<span class="text-[10px] text-rose-600">(Nonaktif)</span>@endif
                                                </p>
                                                <p class="text-[11px] text-[#7B8794] font-mono">
                                                    {{ strtoupper($emp->role_type) }} &bull; Gaji: {{ (float) $emp->base_salary > 0 ? 'Rp ' . number_format((float) $emp->base_salary, 0, ',', '.') : '-' }}
                                                </p>
                                            </div>
                                        </label>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button type="button" wire:click="editMasterEmployee({{ $emp->id }})" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-[#263445]">Edit</button>
                                            <button type="button" wire:click="archiveMasterEmployee({{ $emp->id }})" wire:confirm="Arsipkan karyawan {{ $emp->name }}?" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-[11px] font-bold text-rose-700">Arsip</button>
                                        </div>
                                    </div>
                                @empty
                                    <p class="p-4 text-xs text-center text-[#7B8794]">Belum ada data karyawan master. Silakan tambah di form sebelah kanan.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="space-y-3 bg-[#F5F7FA] p-4 rounded-xl border border-[#E5EAF0]">
                            @if($editingEmployeeId)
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
                            @else
                                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800">Tambah Karyawan Master Baru</h4>
                                <form wire:submit.prevent="createMasterEmployee" class="space-y-2.5 text-xs">
                                    <div>
                                        <label class="block font-bold text-[#263445] mb-1">Nama Lengkap *</label>
                                        <input type="text" wire:model="newEmpName" required placeholder="Nama karyawan..." class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white">
                                        @error('newEmpName') <p class="text-rose-600 text-[11px] mt-0.5">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-bold text-[#263445] mb-1">Kode (Opsional)</label>
                                            <input type="text" wire:model="newEmpCode" placeholder="EMP-001" class="w-full rounded-xl border border-[#E5EAF0] px-3 py-2 bg-white font-mono">
                                            @error('newEmpCode') <p class="text-rose-600 text-[11px] mt-0.5">{{ $message }}</p> @enderror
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
                                        <span>Langsung tetapkan ke bulan {{ $period->monthlyWorkspace->name }} {{ $period->operationalYear->year }}</span>
                                    </label>
                                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold">Simpan Karyawan Baru</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endteleport
    @endif

    <!-- MODAL 2: AUDIT FORMULA & REFERENSI EKSTERNAL -->
    @if($showAuditModal)
        @teleport('body')
            <div class="fixed inset-0 z-[1000] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-[#142B4A]/30 backdrop-blur-xs" wire:click="$set('showAuditModal', false)"></div>
                <div class="min-h-full flex items-center justify-center p-4">
                    <div class="relative z-10 w-full max-w-3xl rounded-2xl bg-white border border-[#DCE3EC] shadow-2xl overflow-hidden" @click.stop>
                        <div class="px-6 py-4 border-b border-[#E5EAF0] flex items-center justify-between bg-amber-50">
                            <div>
                                <h3 class="text-base font-extrabold text-amber-950">Audit Dependensi Formula Eksternal</h3>
                                <p class="text-xs text-amber-800">Daftar {{ $externalAudit['unresolved_formula_count'] }} formula dari workbook referensi yang membutuhkan file eksternal atau konfirmasi Owner.</p>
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
                                        @foreach($externalAudit['external_references'] as $ref)
                                            <tr>
                                                <td class="py-2 px-3 font-bold text-[#263445]">{{ $ref['cells'] }}</td>
                                                <td class="py-2 px-3 font-mono text-amber-800">{{ $ref['excel_formula_pattern'] }}</td>
                                                <td class="py-2 px-3 font-mono">{{ $ref['missing_workbook'] }}</td>
                                                <td class="py-2 px-3 text-[#526780]">{{ $ref['expected_dependency'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="space-y-1.5">
                                <h4 class="font-bold text-[#263445]">Catatan Perbedaan Workbook:</h4>
                                <ul class="list-disc pl-5 space-y-1 text-[#526780]">
                                    @foreach($externalAudit['workbook_discrepancies'] as $disc)
                                        <li><strong>{{ $disc['sheet'] }} ({{ $disc['cells'] }})</strong>: {{ $disc['detail'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endteleport
    @endif
</div>

@script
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
@endscript
