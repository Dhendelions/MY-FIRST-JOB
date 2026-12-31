@extends('layouts.app', ['title' => 'Komparasi Tahunan — PT Dadhen Mandiri'])

@section('content')
<div class="w-full max-w-7xl min-w-0 mx-auto px-3.5 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-5 sm:space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-4 sm:pb-6 border-b border-slate-200">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-[11px] sm:text-xs uppercase tracking-wider">
                    Komparasi Lintas Tahun
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-semibold text-slate-500">PT Dadhen Mandiri</span>
            </div>
            <h1 class="text-xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1">Komparasi Tahunan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Perbandingan kinerja keuangan konsolidasi, operasional Analisa, dan beban Payroll lintas seluruh tahun operasional terdaftar (termasuk tahun yang diarsipkan).
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex items-center gap-2 sm:gap-3 shrink-0">
            <a href="{{ route('company.analytics') }}" class="px-3 sm:px-4 py-2.5 sm:py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl transition-all shadow-xs flex items-center justify-center gap-1.5 text-center">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                <span>Analitik Perusahaan</span>
            </a>
            <a href="{{ route('dashboard') }}" class="px-3 sm:px-4 py-2.5 sm:py-2 bg-[#142B4A] hover:bg-[#1B355A] text-white text-xs font-bold rounded-xl transition-all shadow-xs hover:-translate-y-0.5 text-center flex items-center justify-center">
                Kembali ke Dasbor
            </a>
        </div>
    </div>

    <!-- Comparison Cards (Mobile < 768px) & Table (Desktop >= 768px) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Tabel Komparasi Konsolidasi Seluruh Tahun Operasional</h3>
                <p class="text-xs text-slate-500">Sumber data: Agregasi langsung Analisa (Rank, Margin, Analisa, Cost) &amp; Modul Payroll</p>
            </div>
            <span class="text-xs font-mono text-slate-500 font-semibold shrink-0">Total: {{ count($comparisonList) }} Tahun Terdaftar</span>
        </div>

        <!-- Mobile Card List (< 768px) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($comparisonList as $item)
                @php $cp = $item['payroll'] ?? []; @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-black text-slate-900">{{ $item['year'] }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $item['is_archived'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $item['is_archived'] ? 'Diarsipkan' : 'Aktif' }}
                            </span>
                        </div>
                        <a href="{{ route('company.analytics', ['year' => $item['year']]) }}" class="px-3 py-1.5 bg-sky-50 text-sky-700 hover:bg-sky-100 rounded-lg font-bold text-xs">
                            Detail →
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Omzet (Rp)</span>
                            <span class="font-mono font-bold text-slate-800 tabular-nums">{{ isset($item['financial']['total_omset']) && $item['financial']['total_omset'] > 0 ? number_format($item['financial']['total_omset'], 0, ',', '.') : '-' }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Laba Bersih (Rp)</span>
                            <span class="font-mono font-black tabular-nums {{ ($item['financial']['total_nett'] ?? 0) < 0 ? 'text-rose-600' : 'text-sky-600' }}">{{ isset($item['financial']['total_nett']) && $item['financial']['total_nett'] != 0 ? number_format($item['financial']['total_nett'], 0, ',', '.') : '-' }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Gross Margin</span>
                            <span class="font-mono font-bold text-emerald-600 tabular-nums">{{ isset($item['financial']['total_margin']) && $item['financial']['total_margin'] > 0 ? number_format($item['financial']['total_margin'], 0, ',', '.') : '-' }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Beban Payroll</span>
                            <span class="font-mono font-bold text-emerald-700 tabular-nums">{{ ($cp['total_payroll_expense'] ?? 0) > 0 ? number_format($cp['total_payroll_expense'], 0, ',', '.') : '-' }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-slate-400">Belum ada tahun operasional terdaftar.</div>
            @endforelse
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                    <tr>
                        <th class="px-4 py-4">Tahun</th>
                        <th class="px-4 py-4 font-sans">Status</th>
                        <th class="px-4 py-4 text-right">Omzet (Rp)</th>
                        <th class="px-4 py-4 text-right">Gross Margin (Rp)</th>
                        <th class="px-4 py-4 text-right">Biaya Ops (Rp)</th>
                        <th class="px-4 py-4 text-right text-emerald-700">Beban Payroll (Rp)</th>
                        <th class="px-4 py-4 text-center">Karyawan</th>
                        <th class="px-4 py-4 text-right">Rata-rata Kompensasi</th>
                        <th class="px-4 py-4 text-right text-indigo-700">THR (Rp)</th>
                        <th class="px-4 py-4 text-right">Laba Bersih (Rp)</th>
                        <th class="px-4 py-4 text-right">Input RM (Kg)</th>
                        <th class="px-4 py-4 text-center font-sans">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($comparisonList as $item)
                        @php $cp = $item['payroll'] ?? []; @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-4 font-sans font-black text-slate-900 text-sm">
                                {{ $item['year'] }}
                            </td>
                            <td class="px-4 py-4 font-sans">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $item['is_archived'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $item['is_archived'] ? 'Diarsipkan' : 'Aktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-right text-slate-800 font-bold">
                                {{ isset($item['financial']['total_omset']) && $item['financial']['total_omset'] > 0 ? number_format($item['financial']['total_omset'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right text-emerald-600 font-bold">
                                {{ isset($item['financial']['total_margin']) && $item['financial']['total_margin'] > 0 ? number_format($item['financial']['total_margin'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right text-amber-600">
                                {{ isset($item['financial']['total_cost']) && $item['financial']['total_cost'] > 0 ? number_format($item['financial']['total_cost'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right font-semibold text-emerald-700">
                                {{ ($cp['total_payroll_expense'] ?? 0) > 0 ? number_format($cp['total_payroll_expense'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-center text-slate-700">
                                {{ ($cp['employee_count'] ?? 0) > 0 ? $cp['employee_count'] : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right text-slate-700">
                                {{ ($cp['average_compensation'] ?? 0) > 0 ? number_format($cp['average_compensation'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right text-indigo-700">
                                {{ ($cp['thr_total'] ?? 0) > 0 ? number_format($cp['thr_total'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right font-black {{ ($item['financial']['total_nett'] ?? 0) < 0 ? 'text-rose-600' : 'text-sky-600' }}">
                                {{ isset($item['financial']['total_nett']) && $item['financial']['total_nett'] != 0 ? number_format($item['financial']['total_nett'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-right text-slate-700">
                                {{ isset($item['operational']['total_rm_kg']) && $item['operational']['total_rm_kg'] > 0 ? number_format($item['operational']['total_rm_kg'], 1, ',', '.') : '-' }}
                            </td>
                            <td class="px-4 py-4 text-center font-sans">
                                <a href="{{ route('company.analytics', ['year' => $item['year']]) }}" class="px-3 py-1 bg-sky-50 text-sky-700 hover:bg-sky-100 rounded-lg font-bold text-xs transition-colors">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-6 py-8 text-center text-slate-400 font-sans">
                                Belum ada tahun operasional terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
