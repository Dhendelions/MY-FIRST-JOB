<div class="meal-allowance-workspace-root spreadsheet-surface relative flex-1 flex flex-col min-h-0 min-w-0 bg-white"
     x-data="{
        isLocked: @js($isLocked),
        activeCoord: 'A1',
        activeValue: 'TANGGAL',
        originalValue: 'TANGGAL',
        selectedIndex: null,
        selectedField: null,
        canEdit: false,
        saveState: 'saved',
        saveMessage: '',
        savePromise: null,
        selectCell(coord, field, value, index, cell) {
            document.querySelectorAll('.meal-cell.is-selected').forEach(selected => selected.classList.remove('is-selected'));
            if (cell) cell.classList.add('is-selected');
            this.activeCoord = coord;
            this.selectedField = field;
            this.selectedIndex = index;
            let displayValue = value ?? '';
            if (field === 'price' && displayValue !== '') {
                displayValue = 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(displayValue) || 0);
            }
            this.activeValue = String(displayValue);
            this.originalValue = this.activeValue;
            this.canEdit = !!field && !this.isLocked;
            this.saveMessage = '';
            this.$nextTick(() => this.$refs.formulaBar.focus({ preventScroll: true }));
        },
        async saveActiveCell() {
            if (!this.canEdit || this.selectedIndex === null || !this.selectedField) return true;
            const value = this.activeValue.trim();
            if (value === this.originalValue) return true;
            if (this.savePromise) return this.savePromise;
            const index = this.selectedIndex;
            const field = this.selectedField;
            const coord = this.activeCoord;
            this.saveState = 'saving';
            this.saveMessage = '';
            this.savePromise = (async () => {
                try {
                    const saved = await $wire.saveCell(index, field, value);
                    if (saved === false) {
                        this.saveState = 'error';
                        this.saveMessage = 'Data gagal disimpan. Periksa kembali nilainya.';
                        return false;
                    }
                    if (this.activeCoord === coord) this.originalValue = value;
                    this.saveState = 'saved';
                    return true;
                } catch (error) {
                    this.saveState = 'error';
                    this.saveMessage = 'Data gagal disimpan. Periksa koneksi dan coba lagi.';
                    console.error('Gagal menyimpan Uang Makan:', error);
                    return false;
                } finally {
                    this.savePromise = null;
                }
            })();
            return this.savePromise;
        },
        async navigateTo(url) {
            if (await this.saveActiveCell()) window.location.href = url;
        }
     }">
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
        .meal-sheet-table th,
        .meal-sheet-table td {
            height: 32px;
            padding: 2px 6px;
            box-sizing: border-box;
            border-right: 1px solid #d8e5f0;
            border-bottom: 1px solid #d8e5f0;
            background-clip: padding-box;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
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
        .meal-sheet-table .meal-corner {
            top: 0;
            z-index: 60;
            padding: 0;
            background: #e4f0fb;
            color: #142b4a;
        }
        .meal-sheet-table .meal-row-number-header {
            top: 24px;
            z-index: 60;
            height: 34px;
            background: #28506a;
            color: #fff;
            border-color: #b7c8d6;
            font-size: 11px;
            font-weight: 700;
        }
        .meal-sheet-table .meal-row-number {
            z-index: 20;
            background: #fff;
            color: #64748b;
            border-color: #cbd5e1;
            font-size: 11px;
            font-weight: 600;
        }
        .meal-sheet-table .meal-column-letter {
            position: sticky;
            top: 0;
            z-index: 30;
            height: 24px;
            padding: 0 4px;
            background: #fff;
            color: #64748b;
            border-color: #d8e5f0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }
        .meal-sheet-table .meal-column-letter.meal-core-column {
            background: #e4f0fb;
            color: #142b4a;
            border-color: #bfd7ec;
        }
        .meal-sheet-table .meal-data-header {
            position: sticky;
            top: 24px;
            z-index: 25;
            height: 34px;
            background: #fff;
            color: #142b4a;
            border-color: #d8e5f0;
            text-align: center;
            font-family: Calibri, 'Segoe UI', Inter, Arial, sans-serif;
            font-size: 13px;
            font-weight: 700;
        }
        .meal-sheet-table .meal-data-header.meal-core-column {
            background: #28506a;
            color: #fff;
            border-color: #b7c8d6;
        }
        .meal-sheet-table .meal-column-letter.meal-frozen,
        .meal-sheet-table .meal-data-header.meal-frozen {
            left: 48px;
            z-index: 50;
        }
        .meal-sheet-table .meal-cell {
            height: 38px;
            background: #fff;
            cursor: cell;
        }
        .meal-sheet-table .meal-core-row .meal-row-number,
        .meal-sheet-table .meal-core-cell {
            background: #edf5fb;
        }
        .meal-sheet-table .meal-core-row:nth-child(even) .meal-row-number,
        .meal-sheet-table .meal-core-row:nth-child(even) .meal-core-cell {
            background: #e3eff8;
        }
        .meal-sheet-table .meal-core-cell:hover { background: #d5eafa !important; }
        .meal-sheet-table .meal-cell.is-selected {
            z-index: 22;
            box-shadow: inset 0 0 0 2px #0284c7;
        }
        .meal-sheet-table .meal-cell.is-selected:not(.meal-frozen) { position: relative; }
        .meal-sheet-table .meal-frozen {
            position: sticky;
            left: 48px;
            z-index: 15;
            background-clip: padding-box;
        }
        .meal-sheet-table tbody .meal-cell.meal-frozen { z-index: 35; }
        .meal-sheet-table tbody .meal-cell.meal-frozen.is-selected {
            position: sticky;
            left: 48px;
            z-index: 36;
        }
        .meal-sheet-table .meal-total-row .meal-total-main {
            height: 40px;
            background: #386e87 !important;
            color: #fff;
            font-weight: 800;
            border-top: 2px solid #28506a;
        }
        .meal-sheet-table .meal-total-label {
            text-align: right;
            padding-right: 10px;
        }
        .meal-sheet-table .meal-total-price { text-align: right; }
        .meal-sheet-table .meal-empty { cursor: cell; background: #fff !important; }
        .meal-formula-input:focus {
            outline: none;
            background: #f0f9ff;
            border-color: #7dd3fc;
        }
        @media (max-width: 640px) {
            .meal-toolbar-label { display: none; }
        }
    </style>

    @php
        $letters = range('A', 'Z');
        $dataColumns = [
            'A' => ['title' => 'TANGGAL', 'width' => 170],
            'B' => ['title' => 'NAMA BARANG', 'width' => 300],
            'C' => ['title' => 'JUMLAH/KG', 'width' => 170],
            'D' => ['title' => 'HARGA', 'width' => 210],
        ];
    @endphp

    <div class="h-10 bg-white border-b border-slate-200 px-3 flex items-center gap-2 text-xs shrink-0 shadow-2xs formula-bar-container"
         style="position:sticky;top:0;z-index:70;border-top:2px solid #059669;">
        <div class="w-16 h-7 bg-slate-100 border border-slate-300 rounded flex items-center justify-center font-mono font-bold text-slate-800 shadow-inner shrink-0"
             x-text="activeCoord">A1</div>
        <div class="px-1.5 font-mono font-bold italic text-slate-400 select-none shrink-0">fx</div>
        <span class="w-px h-5 bg-slate-200 shrink-0"></span>
        <input type="text"
               x-ref="formulaBar"
               x-model="activeValue"
               @keydown.enter.prevent="saveActiveCell()"
               @blur="saveActiveCell()"
               :readonly="!canEdit || isLocked"
               :placeholder="canEdit ? 'Masukkan nilai di sini, lalu tekan Enter' : 'Pilih sel yang bisa diedit untuk memasukkan nilai'"
               class="meal-formula-input flex-1 min-w-0 h-7 px-2.5 bg-transparent border border-transparent rounded text-slate-800 font-mono text-xs">

        <a href="{{ route('company.workspace', [$workspaceYear, $workspaceMonth]) }}"
           @click.prevent="navigateTo($el.href)"
           class="px-2.5 py-1 rounded-lg bg-[#142B4A] hover:bg-[#1D3A63] text-white text-[11px] font-semibold flex items-center gap-1.5 shrink-0 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
            </svg>
            Analisa
        </a>
        @if(auth()->user()?->isOwner())
            <a href="{{ route('payroll.workspace', [$workspaceYear, $workspaceMonth, 'absensi']) }}"
               @click.prevent="navigateTo($el.href)"
               class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold flex items-center gap-1.5 shrink-0 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Payroll
            </a>
        @endif
        <a href="{{ route('meal-allowance.export', [$workspaceYear, $workspaceMonth]) }}"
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
    <div x-show="saveMessage" x-cloak class="px-3 py-1 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs shrink-0" x-text="saveMessage"></div>
    @error('value')
        <div class="px-3 py-1 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs shrink-0">{{ $message }}</div>
    @enderror

    <div class="flex-1 flex flex-col min-h-0 min-w-0 p-2 sm:p-3 overflow-hidden">
        <div class="meal-sheet-scroll flex-1 min-h-0 min-w-0">
            <table class="meal-sheet-table">
                <colgroup>
                    <col style="width:48px;min-width:48px;max-width:48px">
                    @foreach($letters as $letter)
                        <col style="width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;min-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;max-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px">
                    @endforeach
                </colgroup>
                <thead>
                    <tr>
                        <th class="meal-corner">#</th>
                        @foreach($letters as $letter)
                            @php $isCoreColumn = in_array($letter, ['A', 'B', 'C', 'D'], true); @endphp
                            <th class="meal-column-letter {{ $isCoreColumn ? 'meal-core-column' : '' }} {{ $letter === 'A' ? 'meal-frozen' : '' }}"
                                wire:key="meal-letter-{{ $letter }}"
                                style="width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;min-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;max-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px">
                                {{ $letter }}
                            </th>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="meal-row-number-header">NO</th>
                        @foreach($letters as $letter)
                            @php $column = $dataColumns[$letter] ?? null; @endphp
                            <th class="meal-data-header {{ isset($column) ? 'meal-core-column' : '' }} {{ $letter === 'A' ? 'meal-frozen' : '' }}"
                                @click="selectCell('{{ $letter }}1', null, @js($column['title'] ?? ''), null, $el)"
                                style="width:{{ $column['width'] ?? 120 }}px;min-width:{{ $column['width'] ?? 120 }}px;max-width:{{ $column['width'] ?? 120 }}px">
                                {{ $column['title'] ?? '' }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $index => $row)
                        @php $sheetRow = $index + 2; @endphp
                        <tr wire:key="meal-row-{{ $index }}" class="meal-core-row">
                            <th class="meal-row-number">{{ $index + 1 }}</th>
                            @foreach($letters as $letter)
                                @php
                                    $fieldByLetter = ['A' => 'purchase_date', 'B' => 'item_name', 'C' => 'quantity_kg', 'D' => 'price'];
                                    $field = $fieldByLetter[$letter] ?? null;
                                    $value = match ($letter) {
                                        'A' => $row['purchase_date'],
                                        'B' => $row['item_name'],
                                        'C' => $row['quantity_kg'],
                                        'D' => $row['price'] !== '' ? 'Rp ' . number_format((float) $row['price'], 0, ',', '.') : '',
                                        default => '',
                                    };
                                    $coord = $letter . $sheetRow;
                                @endphp
                                @php $isCoreColumn = isset($field); @endphp
                                <td wire:key="meal-cell-{{ $coord }}"
                                    @click="selectCell('{{ $coord }}', @js($field), @js($value), @js($field ? $index : null), $el)"
                                    class="meal-cell {{ $isCoreColumn ? 'meal-core-cell' : 'meal-empty' }} {{ $letter === 'A' ? 'meal-frozen' : '' }}"
                                    data-meal-coordinate="{{ $coord }}"
                                    title="{{ $field ? 'Klik sel, lalu edit melalui formula bar' : '' }}"
                                    style="width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;min-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;max-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;text-align:{{ in_array($letter, ['C','D'], true) ? 'right' : 'left' }}">
                                    {{ $value }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr class="meal-total-row">
                        <th class="meal-row-number meal-total-main">11</th>
                        @foreach($letters as $letter)
                            @php
                                $totalValue = match ($letter) {
                                    'C' => 'TOTAL',
                                    'D' => 'Rp ' . number_format($total, 0, ',', '.'),
                                    default => '',
                                };
                                $totalClass = $letter === 'C' ? 'meal-total-label' : ($letter === 'D' ? 'meal-total-price' : '');
                                $coord = $letter . '12';
                            @endphp
                            <td @click="selectCell('{{ $coord }}', null, @js($totalValue), null, $el)"
                                class="meal-cell {{ in_array($letter, ['A', 'B', 'C', 'D'], true) ? 'meal-total-main' : 'meal-empty' }} {{ $letter === 'A' ? 'meal-frozen' : '' }} {{ $totalClass }}"
                                style="width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;min-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;max-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px">
                                {{ $totalValue }}
                            </td>
                        @endforeach
                    </tr>
                    @for($gridRow = 13; $gridRow <= 26; $gridRow++)
                        <tr wire:key="meal-empty-row-{{ $gridRow }}">
                            <th class="meal-row-number">{{ $gridRow - 1 }}</th>
                            @foreach($letters as $letter)
                                <td wire:key="meal-empty-cell-{{ $letter }}-{{ $gridRow }}"
                                    @click="selectCell('{{ $letter }}{{ $gridRow }}', null, '', null, $el)"
                                    class="meal-cell meal-empty {{ $letter === 'A' ? 'meal-frozen' : '' }}"
                                    style="width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;min-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px;max-width:{{ $dataColumns[$letter]['width'] ?? 120 }}px">
                                </td>
                            @endforeach
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </div>
</div>
