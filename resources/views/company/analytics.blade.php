@extends('layouts.app', ['title' => 'Analitik Perusahaan — PT Dadhen Mandiri'])

@section('content')
@php
    $monthOptions = $monthOptions ?? [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $selectedMonth = $selectedMonth ?? null;
    $scopeLabel = $selectedMonth ? ($monthOptions[$selectedMonth] ?? 'Bulan ' . $selectedMonth) . ' ' . ($selectedYear?->year ?? '') : 'Setahun Penuh ' . ($selectedYear?->year ?? '');
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    <!-- 1. Header & Quick Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 font-bold text-xs uppercase tracking-wider">
                    Portal Eksekutif
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-semibold text-slate-500">PT Dadhen Mandiri</span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                    Owner Only
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mt-1">Analitik Perusahaan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Modul analisis terintegrasi untuk performa keuangan konsolidasi, operasional produksi Analisa, penggajian Payroll, dan komparasi lintas tahun.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all shadow-xs flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Dasbor</span>
            </a>
            @if($selectedYear)
                @php
                    $firstMw = $selectedMonth
                        ? ($selectedYear->monthlyWorkspaces->firstWhere('month', $selectedMonth) ?? $selectedYear->monthlyWorkspaces->first())
                        : $selectedYear->monthlyWorkspaces->first();
                @endphp
                @if($firstMw)
                    <a href="{{ route('group.workspace', $firstMw->group_id) }}" class="px-4 py-2 rounded-xl bg-[#142B4A] hover:bg-[#1B355A] text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 hover:-translate-y-0.5">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Buka Ruang Kerja {{ $selectedYear->year }}</span>
                    </a>
                @endif
            @endif
        </div>
    </div>

    <!-- 2. Sub-Module Navigation Tabs (5 Tabs) -->
    <div class="flex items-center gap-2 border-b border-[#E5EAF0] overflow-x-auto pb-px">
        <a href="{{ route('company.analytics', array_filter(['tab' => 'overview', 'year' => $selectedYear?->year, 'month' => $selectedMonth])) }}"
           class="px-4 py-2.5 font-bold text-xs rounded-t-xl transition-all flex items-center gap-2 border-b-2 whitespace-nowrap {{ $activeTab === 'overview' ? 'border-[#142B4A] text-[#142B4A] bg-[#F5F7FA]' : 'border-transparent text-[#526780] hover:text-[#263445] hover:bg-[#F5F7FA]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            <span>1. Ringkasan</span>
        </a>

        <a href="{{ route('company.analytics', array_filter(['tab' => 'financial', 'year' => $selectedYear?->year, 'month' => $selectedMonth])) }}"
           class="px-4 py-2.5 font-bold text-xs rounded-t-xl transition-all flex items-center gap-2 border-b-2 whitespace-nowrap {{ $activeTab === 'financial' ? 'border-[#142B4A] text-[#142B4A] bg-[#F5F7FA]' : 'border-transparent text-[#526780] hover:text-[#263445] hover:bg-[#F5F7FA]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>2. Analitik Keuangan</span>
        </a>

        <a href="{{ route('company.analytics', array_filter(['tab' => 'operational', 'year' => $selectedYear?->year, 'month' => $selectedMonth])) }}"
           class="px-4 py-2.5 font-bold text-xs rounded-t-xl transition-all flex items-center gap-2 border-b-2 whitespace-nowrap {{ $activeTab === 'operational' ? 'border-[#142B4A] text-[#142B4A] bg-[#F5F7FA]' : 'border-transparent text-[#526780] hover:text-[#263445] hover:bg-[#F5F7FA]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
            <span>3. Analitik Operasional</span>
        </a>

        @if($user->isOwner())
            <a href="{{ route('company.analytics', array_filter(['tab' => 'payroll', 'year' => $selectedYear?->year, 'month' => $selectedMonth])) }}"
               class="px-4 py-2.5 font-bold text-xs rounded-t-xl transition-all flex items-center gap-2 border-b-2 whitespace-nowrap {{ $activeTab === 'payroll' ? 'border-emerald-700 text-emerald-800 bg-emerald-50/70' : 'border-transparent text-[#526780] hover:text-emerald-800 hover:bg-emerald-50/40' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>4. Analitik Payroll</span>
            </a>
        @endif

        <a href="{{ route('company.analytics', ['tab' => 'comparison']) }}"
           class="px-4 py-2.5 font-bold text-xs rounded-t-xl transition-all flex items-center gap-2 border-b-2 whitespace-nowrap {{ $activeTab === 'comparison' ? 'border-[#142B4A] text-[#142B4A] bg-[#F5F7FA]' : 'border-transparent text-[#526780] hover:text-[#263445] hover:bg-[#F5F7FA]' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            <span>5. Komparasi Tahunan</span>
        </a>
    </div>

    <!-- 3. Period Selector Bar: Operational Year + Monthly Filter (Unless on Comparison Tab) -->
    @if($activeTab !== 'comparison')
        <div class="bg-white p-4 rounded-2xl border border-[#E5EAF0] shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
                    <span class="text-xs font-bold text-[#7B8794] uppercase tracking-wider mr-1">Tahun Operasional:</span>
                    @foreach($allYears as $y)
                        <a href="{{ route('company.analytics', array_filter(['tab' => $activeTab, 'year' => $y->year, 'month' => $selectedMonth])) }}"
                           class="px-3.5 py-1.5 rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 {{ ($selectedYear && $selectedYear->id === $y->id) ? 'bg-[#142B4A] text-white shadow-xs' : 'bg-[#F5F7FA] text-[#526780] hover:bg-[#E5EAF0] hover:text-[#142B4A]' }}">
                            <span>{{ $y->year }}</span>
                            @if($y->is_archived)
                                <span class="text-[9px] px-1 py-0.2 rounded font-normal {{ ($selectedYear && $selectedYear->id === $y->id) ? 'bg-amber-400/20 text-amber-200' : 'bg-amber-100 text-amber-700' }}">Arsip</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if($selectedYear)
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-slate-400">Status:</span>
                        <span class="px-2.5 py-0.5 rounded-full font-bold uppercase text-[10px] {{ $selectedYear->is_archived ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $selectedYear->is_archived ? 'Diarsipkan (Hanya Baca)' : 'Aktif' }}
                        </span>
                        <span class="text-slate-300">•</span>
                        <span class="text-slate-500 font-semibold">Cakupan: {{ $scopeLabel }}</span>
                    </div>
                @endif
            </div>

            @if($selectedYear)
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                    <span class="text-[11px] font-bold text-[#7B8794] uppercase tracking-wider mr-1">Filter Bulan:</span>
                    <a href="{{ route('company.analytics', ['tab' => $activeTab, 'year' => $selectedYear->year]) }}"
                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition-all {{ $selectedMonth === null ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua Bulan
                    </a>
                    @foreach($monthOptions as $mNum => $mLabel)
                        <a href="{{ route('company.analytics', ['tab' => $activeTab, 'year' => $selectedYear->year, 'month' => $mNum]) }}"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-all {{ $selectedMonth === $mNum ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-200 border border-slate-200/70' }}">
                            {{ substr($mLabel, 0, 3) }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 1: RINGKASAN (OVERVIEW) -->
    @if($activeTab === 'overview')
        @php
            $fin = $overviewData['financial_summary'];
            $ops = $overviewData['operational_summary'];
            $pay = $overviewData['payroll_overview'] ?? [];
            $monthly = $overviewData['monthly_breakdown'];
            $hasData = collect($monthly)->contains('has_data', true);
        @endphp

        <!-- Key Consolidated Financial Indicators Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Total Omzet (Revenue)</span>
                    <span class="text-emerald-500 font-mono">IDR</span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono">
                    Rp {{ number_format($fin['total_omset'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500">
                    Nilai penjualan bruto dari lembar kerja Analisa/Rank
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Gross Margin</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                        {{ $fin['margin_pct'] }}%
                    </span>
                </div>
                <div class="text-2xl font-black text-emerald-600 font-mono">
                    Rp {{ number_format($fin['total_margin'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500">
                    Omzet dikurangi beban bahan baku utama (RM)
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Total Biaya Operasional</span>
                    <span class="text-amber-500 font-mono">OPS</span>
                </div>
                <div class="text-2xl font-black text-amber-600 font-mono">
                    Rp {{ number_format($fin['total_cost'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500">
                    Kemasan, kimia, listrik, es & utilitas (non-gaji)
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Laba Bersih Konsolidasi</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[10px] font-bold">
                        {{ $fin['net_profit_margin_pct'] }}%
                    </span>
                </div>
                <div class="text-2xl font-black text-sky-600 font-mono">
                    Rp {{ number_format($fin['total_nett'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-500">
                    Gross Margin − Biaya Ops − Payroll Tercatat
                </div>
            </div>
        </div>

        @if($user->isOwner() && !empty($pay))
            <!-- Dedicated Payroll Performance Section (Visually Distinguished: Emerald Identity) -->
            <div class="bg-white p-6 rounded-2xl border border-emerald-200/80 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-emerald-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">Performa Penggajian & SDM (Payroll) — {{ $scopeLabel }}</h3>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold uppercase">
                                    Modul Payroll
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">Terpisah dari biaya operasional Analisa untuk mencegah penghitungan ganda</p>
                        </div>
                    </div>
                    <a href="{{ route('company.analytics', array_filter(['tab' => 'payroll', 'year' => $selectedYear?->year, 'month' => $selectedMonth])) }}"
                       class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-all shadow-xs">
                        Buka Analitik Payroll →
                    </a>
                </div>

                <!-- 3 Required New Payroll Indicators -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/70 space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Total Biaya Payroll</span>
                            <span class="font-mono">Tercatat</span>
                        </div>
                        <div class="text-xl font-black text-emerald-900 font-mono">
                            Rp {{ number_format($pay['total_payroll_cost'] ?? 0, 0, ',', '.') }}
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
                            <span>Reguler: Rp {{ number_format($pay['regular_payroll_total'] ?? 0, 0, ',', '.') }}</span>
                            <span>•</span>
                            <span>Borongan: Rp {{ number_format($pay['borongan_total'] ?? 0, 0, ',', '.') }}</span>
                            <span>•</span>
                            <span>THR: Rp {{ number_format($pay['thr_total'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/70 space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Jumlah Karyawan</span>
                            <span class="font-mono">SDM</span>
                        </div>
                        <div class="text-xl font-black text-slate-900 font-mono">
                            {{ number_format($pay['employee_count'] ?? 0, 0, ',', '.') }} <span class="text-xs font-sans font-semibold text-slate-500">Karyawan Periode</span>
                        </div>
                        <div class="text-[11px] text-slate-600">
                            Master aktif terdaftar: <strong>{{ $pay['active_master_employees'] ?? 0 }}</strong> • Rata-rata kompensasi: <span class="font-mono">Rp {{ number_format($pay['average_compensation'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/70 space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-emerald-800">
                            <span>Status Penggajian</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-emerald-200 text-emerald-700 font-mono text-[10px]">
                                {{ $pay['payment_completion_pct'] ?? 0 }}% Terbayar
                            </span>
                        </div>
                        <div class="text-sm font-bold text-slate-800 font-mono">
                            Terbayar: <span class="text-emerald-700">Rp {{ number_format($pay['total_payroll_paid'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">Paid: {{ $pay['paid_records_count'] ?? 0 }}</span>
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">Pending: {{ $pay['pending_records_count'] ?? 0 }}</span>
                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-semibold">Unpaid: {{ $pay['unpaid_records_count'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Operational Production Summary Section (Slate/Blue Identity - Preserved Intact) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Indikator Produksi & Rendemen ({{ $scopeLabel }})</h3>
                    <p class="text-xs text-slate-500">Data agregasi operasional murni dari lembar kerja Analisa</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-mono text-xs font-semibold">
                    {{ count($monthly) }} Siklus Bulanan
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Total Raw Material</span>
                    <div class="text-xl font-black text-slate-800 font-mono">{{ number_format($ops['total_rm_kg'], 1, ',', '.') }} <span class="text-xs font-normal">Kg</span></div>
                    <p class="text-[10px] text-slate-400">Bahan baku ikan/udang masuk</p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Hasil Fillet</span>
                    <div class="text-xl font-black text-slate-800 font-mono">{{ number_format($ops['total_fillet_kg'], 1, ',', '.') }} <span class="text-xs font-normal">Kg</span></div>
                    <p class="text-[10px] text-slate-400">Rendemen fillet: {{ $ops['rendemen_fillet_pct'] }}%</p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Finished Goods</span>
                    <div class="text-xl font-black text-slate-800 font-mono">{{ number_format($ops['total_finished_goods_kg'], 1, ',', '.') }} <span class="text-xs font-normal">Kg</span></div>
                    <p class="text-[10px] text-slate-400">Produk siap edar/ekspor</p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[11px] font-bold uppercase text-slate-400">Total Rendemen</span>
                    <div class="text-xl font-black text-indigo-600 font-mono">{{ $ops['total_rendemen_pct'] }}%</div>
                    <p class="text-[10px] text-slate-400">Rasio output terhadap input</p>
                </div>
            </div>
        </div>

        <!-- Monthly Performance Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Performa Bulanan ({{ $scopeLabel }})</h3>
                    <p class="text-xs text-slate-500">Rincian omzet, bahan baku, biaya operasional, payroll, dan laba bersih per bulan</p>
                </div>
                @if(!$hasData)
                    <span class="text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-medium">
                        Belum Ada Transaksi Tercatat
                    </span>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5">Bulan</th>
                            <th class="px-5 py-3.5 text-right">Omzet (Rp)</th>
                            <th class="px-5 py-3.5 text-right">Bahan Baku / RM (Rp)</th>
                            <th class="px-5 py-3.5 text-right">Gross Margin (Rp)</th>
                            <th class="px-5 py-3.5 text-right">Biaya Ops (Rp)</th>
                            <th class="px-5 py-3.5 text-right text-emerald-700">Payroll (Rp)</th>
                            <th class="px-5 py-3.5 text-right">Laba Bersih (Rp)</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach($monthly as $m)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5 font-sans font-bold text-slate-800">{{ $m['name'] }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-700">{{ $m['financial']['omset'] > 0 ? number_format($m['financial']['omset'], 0, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600">{{ $m['financial']['rm'] > 0 ? number_format($m['financial']['rm'], 0, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-bold text-emerald-600">{{ $m['financial']['margin'] > 0 ? number_format($m['financial']['margin'], 0, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3.5 text-right text-amber-600">{{ $m['financial']['cost'] > 0 ? number_format($m['financial']['cost'], 0, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold text-emerald-700">{{ $m['financial']['payroll'] > 0 ? number_format($m['financial']['payroll'], 0, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-black {{ $m['financial']['nett'] < 0 ? 'text-rose-600' : 'text-sky-600' }}">
                                    {{ ($m['financial']['nett'] != 0) ? number_format($m['financial']['nett'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-center font-sans">
                                    <a href="{{ route('group.workspace', $m['group_id']) }}" class="text-sky-600 hover:text-sky-700 font-bold hover:underline">
                                        Buka Ruang Kerja
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- TAB 2: ANALITIK KEUANGAN -->
    @if($activeTab === 'financial')
        @php
            $fin = $financialData['financial_summary'] ?? [];
            $audit = $financialData['recognition_audit'] ?? [];
            $monthly = $financialData['monthly_breakdown'] ?? [];
        @endphp

        <!-- Consolidated Recognition & Anti-Double-Counting Notice -->
        <div class="bg-[#F5F7FA] border border-[#E5EAF0] rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#142B4A] text-white text-[10px] font-bold uppercase tracking-wider">
                        Aturan Pengakuan Keuangan Konsolidasi
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                        Anti-Double-Counting Aktif
                    </span>
                </div>
                <p class="text-sm font-bold text-[#263445]">
                    Laba Bersih Konsolidasi = Gross Margin − Biaya Operasional (Analisa Cost) − Beban Kompensasi Karyawan (Payroll)
                </p>
                <p class="text-xs text-[#526780]">
                    Lembar kerja <strong>Cost Analisa</strong> diaudit hanya memuat biaya produksi/kemasan/utilitas tanpa gaji karyawan. Sumber modul Payroll diutamakan di atas sel Rank baris 6 agar tidak terjadi penghitungan ganda, serta memisahkan beban <strong>Tercatat (Accrual)</strong> vs <strong>Terbayar (Cash Paid)</strong>.
                </p>
            </div>
            <div class="shrink-0 bg-white rounded-xl border border-[#E5EAF0] px-4 py-3 text-xs space-y-1">
                <div class="text-slate-500">Laba Bersih Berbasis Kas (Payroll Terbayar):</div>
                <div class="text-base font-black text-emerald-700 font-mono">
                    Rp {{ number_format($fin['total_nett_cash'] ?? 0, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Separated Operational vs Payroll Breakdown Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Bahan Baku (RM Analisa)</span>
                <div class="text-2xl font-black text-slate-800 font-mono">
                    Rp {{ number_format($fin['total_rm'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-xs text-slate-500">Pengadaan bahan baku langsung dari lembar Margin</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Biaya Produksi & Ops (Analisa)</span>
                <div class="text-2xl font-black text-amber-600 font-mono">
                    Rp {{ number_format($fin['total_cost'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-xs text-slate-500">Kemasan, listrik, air, es, transport & sewa (non-gaji)</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-xs space-y-2">
                <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Beban Payroll Tercatat</span>
                <div class="text-2xl font-black text-emerald-800 font-mono">
                    Rp {{ number_format($fin['total_payroll'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-xs text-slate-500">
                    Reguler: Rp {{ number_format($fin['total_regular_payroll'] ?? 0, 0, ',', '.') }} • Borongan: Rp {{ number_format($fin['total_borongan'] ?? 0, 0, ',', '.') }} • THR: Rp {{ number_format($fin['total_thr'] ?? 0, 0, ',', '.') }}
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-xs space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Realisasi Pembayaran Payroll</span>
                <div class="text-2xl font-black text-indigo-600 font-mono">
                    Rp {{ number_format($fin['total_payroll_paid'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-xs text-rose-600 font-semibold">
                    Belum dibayar / Pending: Rp {{ number_format($fin['total_payroll_unpaid'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- Consolidated Monthly Financial Ledger Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Buku Besar Finansial Konsolidasi ({{ $scopeLabel }})</h3>
                    <p class="text-xs text-slate-500">Memisahkan biaya produksi Analisa dan beban Payroll tercatat vs terbayar</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase {{ ($financialData['is_archived'] ?? false) ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ ($financialData['is_archived'] ?? false) ? 'Tahun Diarsipkan' : 'Tahun Aktif' }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Bulan</th>
                            <th class="px-4 py-3 text-right">Omzet (Rp)</th>
                            <th class="px-4 py-3 text-right">RM (Rp)</th>
                            <th class="px-4 py-3 text-right">Gross Margin (Rp)</th>
                            <th class="px-4 py-3 text-right">Biaya Ops (Rp)</th>
                            <th class="px-4 py-3 text-right text-emerald-700">Payroll Tercatat</th>
                            <th class="px-4 py-3 text-right text-indigo-700">Payroll Terbayar</th>
                            <th class="px-4 py-3 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3 text-right">Saldo Kas/Bank</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($monthly as $m)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 font-sans font-bold text-slate-800">{{ $m['name'] }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $m['financial']['omset'] > 0 ? number_format($m['financial']['omset'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ $m['financial']['rm'] > 0 ? number_format($m['financial']['rm'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-600">{{ $m['financial']['margin'] > 0 ? number_format($m['financial']['margin'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right text-amber-600">{{ $m['financial']['cost'] > 0 ? number_format($m['financial']['cost'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right text-emerald-700 font-semibold">{{ $m['financial']['payroll'] > 0 ? number_format($m['financial']['payroll'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right text-indigo-600">{{ $m['financial']['payroll_paid'] > 0 ? number_format($m['financial']['payroll_paid'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-black {{ $m['financial']['nett'] < 0 ? 'text-rose-600' : 'text-sky-600' }}">
                                    {{ $m['financial']['nett'] != 0 ? number_format($m['financial']['nett'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $m['financial']['bank'] > 0 ? number_format($m['financial']['bank'], 0, ',', '.') : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100/80 font-bold border-t border-slate-200 text-slate-900">
                        <tr>
                            <td class="px-4 py-3.5 font-sans">TOTAL {{ $selectedMonth ? strtoupper($monthOptions[$selectedMonth] ?? '') : 'TAHUNAN' }}</td>
                            <td class="px-4 py-3.5 text-right">{{ number_format($fin['total_omset'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right">{{ number_format($fin['total_rm'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right text-emerald-700">{{ number_format($fin['total_margin'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right text-amber-700">{{ number_format($fin['total_cost'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right text-emerald-800">{{ number_format($fin['total_payroll'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right text-indigo-700">{{ number_format($fin['total_payroll_paid'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right text-sky-700">{{ number_format($fin['total_nett'] ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5 text-right">{{ number_format($fin['total_bank'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <!-- TAB 3: ANALITIK OPERASIONAL (PRESERVED UNCHANGED) -->
    @if($activeTab === 'operational')
        @php
            $ops = $operationalData['operational_summary'] ?? [];
            $utils = $operationalData['utilities_and_supplies'] ?? [];
            $monthly = $operationalData['monthly_breakdown'] ?? [];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Input Bahan Baku (Raw Material)</span>
                <div class="text-2xl font-black text-slate-800 font-mono">
                    {{ number_format($ops['total_rm_kg'] ?? 0, 1, ',', '.') }} <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500">Volume total ikan/udang yang diproses pada periode ini</p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Hasil Fillet & Rendemen</span>
                <div class="text-2xl font-black text-emerald-600 font-mono">
                    {{ number_format($ops['total_fillet_kg'] ?? 0, 1, ',', '.') }} <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500">Rasio fillet terhadap bahan baku: <strong>{{ $ops['rendemen_fillet_pct'] ?? 0 }}%</strong></p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Finished Goods Siap Jual</span>
                <div class="text-2xl font-black text-sky-600 font-mono">
                    {{ number_format($ops['total_finished_goods_kg'] ?? 0, 1, ',', '.') }} <span class="text-sm font-normal text-slate-400">Kg</span>
                </div>
                <p class="text-xs text-slate-500">Total rendemen keseluruhan: <strong>{{ $ops['total_rendemen_pct'] ?? 0 }}%</strong></p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Rincian Pengeluaran Bahan Pendukung & Utilitas</h3>
                    <p class="text-xs text-slate-500">Diringkas dari lembar kerja Cost dan Pendukung</p>
                </div>
                <span class="text-xs font-mono text-slate-400">{{ $scopeLabel }}</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 text-xs font-mono">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Master Carton (MC)</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['packaging_mc'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Polybag (PB)</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['packaging_pb'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Chemicals</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['chemicals'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Listrik / PLN</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['listrik'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Air & Es</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format(($utils['air'] ?? 0) + ($utils['es'] ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Solar / BBM</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['solar'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Transportasi</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['transport'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Cold Storage</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['cold_storage'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                    <span class="text-[10px] font-sans font-bold text-slate-400 uppercase">Sewa / Fasilitas</span>
                    <div class="font-bold text-slate-800">Rp {{ number_format($utils['sewa'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 4: ANALITIK PAYROLL (STRICTLY OWNER ONLY) -->
    @if($activeTab === 'payroll' && $user->isOwner())
        @php
            $pSum = $payrollData['summary'] ?? [];
            $pCharts = $payrollData['charts'] ?? [];
            $pTables = $payrollData['tables'] ?? [];
            $trends = $pCharts['monthly_payroll_trends'] ?? [];
            $dist = $pCharts['cost_distribution'] ?? [];
            $comp = $pCharts['compensation_composition'] ?? ['by_group' => [], 'by_component' => []];
            $empTrends = $pCharts['employee_count_trends'] ?? [];
            $empSummary = $pTables['employee_summary'] ?? [];
            $payStatus = $pTables['payment_status'] ?? [];
            $monthlyRecap = $pTables['monthly_recap'] ?? [];

            $maxTrendCost = max(1.0, (float) collect($trends)->max('total_cost'));
            $maxEmpTrend = max(1, (int) collect($empTrends)->max('total_employees'));
            $groupTotal = max(1.0, (float) collect($comp['by_group'] ?? [])->sum('amount'));
        @endphp

        <!-- 6 Payroll KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-emerald-700 font-bold uppercase tracking-wider">
                    <span>Total Biaya Payroll</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-mono text-[10px]">
                        {{ $pSum['payment_completion_pct'] ?? 0 }}% Terbayar
                    </span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono">
                    Rp {{ number_format($pSum['total_payroll_cost'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-500">
                    Terbayar: <strong class="text-emerald-700">Rp {{ number_format($pSum['total_payroll_paid'] ?? 0, 0, ',', '.') }}</strong> • Belum: <strong class="text-rose-600">Rp {{ number_format($pSum['total_payroll_unpaid'] ?? 0, 0, ',', '.') }}</strong>
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Jumlah Karyawan</span>
                    <span class="text-emerald-600 font-mono">SDM</span>
                </div>
                <div class="text-2xl font-black text-slate-900 font-mono">
                    {{ number_format($pSum['employee_count'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-500">
                    Karyawan unik dalam periode • Master aktif: {{ $pSum['active_master_employees'] ?? 0 }}
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Rata-Rata Gaji (Net)</span>
                    <span class="text-sky-600 font-mono">AVG</span>
                </div>
                <div class="text-2xl font-black text-sky-700 font-mono">
                    Rp {{ number_format($pSum['average_salary'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-500">
                    Rata-rata gaji pokok: Rp {{ number_format($pSum['average_base_salary'] ?? 0, 0, ',', '.') }}
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Total Bonus</span>
                    <span class="text-indigo-500 font-mono">BONUS</span>
                </div>
                <div class="text-2xl font-black text-indigo-700 font-mono">
                    Rp {{ number_format($pSum['total_bonuses'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-500">
                    Tunjangan tugas (Bongkar/Muat/Lembur/OT): Rp {{ number_format($pSum['total_duties'] ?? 0, 0, ',', '.') }}
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Total Potongan Absensi</span>
                    <span class="text-rose-500 font-mono">POTONGAN</span>
                </div>
                <div class="text-2xl font-black text-rose-600 font-mono">
                    Rp {{ number_format($pSum['total_attendance_deductions'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-500">
                    Akumulasi pengurangan ketidakhadiran karyawan
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-1">
                <div class="flex items-center justify-between text-xs text-slate-400 font-bold uppercase tracking-wider">
                    <span>Total THR</span>
                    <span class="text-emerald-600 font-mono">THR</span>
                </div>
                <div class="text-2xl font-black text-emerald-700 font-mono">
                    Rp {{ number_format($pSum['total_thr'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-500">
                    THR Terbayar: Rp {{ number_format($pSum['thr_paid'] ?? 0, 0, ',', '.') }} • Belum: Rp {{ number_format($pSum['thr_unpaid'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- 4 Visualizations / Charts (Server-Aggregated DB Data, Responsive SVG + Bars) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Chart 1: Monthly Payroll Trends -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">1. Tren Payroll Bulanan ({{ $payrollData['year'] }})</h3>
                        <p class="text-xs text-slate-500">Perbandingan total biaya tercatat vs payroll yang sudah terbayar</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-[#142B4A] inline-block"></span> Tercatat</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500 inline-block"></span> Terbayar</span>
                    </div>
                </div>
                <div class="h-52 flex items-end gap-1.5 pt-4 border-b border-slate-200 px-1">
                    @foreach($trends as $pt)
                        @php
                            $hCost = $maxTrendCost > 0 ? round(($pt['total_cost'] / $maxTrendCost) * 100, 1) : 0;
                            $hPaid = $maxTrendCost > 0 ? round(($pt['total_paid'] / $maxTrendCost) * 100, 1) : 0;
                        @endphp
                        <div class="flex-1 flex flex-col items-center gap-1 group h-full justify-end" title="{{ $pt['name'] }}: Tercatat Rp {{ number_format($pt['total_cost'], 0, ',', '.') }} | Terbayar Rp {{ number_format($pt['total_paid'], 0, ',', '.') }}">
                            <div class="w-full flex items-end justify-center gap-0.5 h-44">
                                <div class="w-2.5 sm:w-3 rounded-t bg-[#142B4A] {{ $pt['is_selected_month'] ? 'opacity-100' : 'opacity-35' }} transition-all" style="height: {{ max($pt['total_cost'] > 0 ? 4 : 0, $hCost) }}%"></div>
                                <div class="w-2.5 sm:w-3 rounded-t bg-emerald-500 {{ $pt['is_selected_month'] ? 'opacity-100' : 'opacity-35' }} transition-all" style="height: {{ max($pt['total_paid'] > 0 ? 4 : 0, $hPaid) }}%"></div>
                            </div>
                            <span class="text-[10px] font-mono {{ ($selectedMonth === $pt['month']) ? 'font-black text-emerald-700' : 'text-slate-500' }}">
                                {{ substr($pt['name'], 0, 3) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Chart 2: Payroll Cost Distribution -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">2. Distribusi Komponen Biaya Payroll</h3>
                    <p class="text-xs text-slate-500">Proporsi gaji pokok, tunjangan, bonus, borongan, THR & potongan ({{ $scopeLabel }})</p>
                </div>
                <div class="space-y-3">
                    @foreach($dist as $d)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700">{{ $d['label'] }}</span>
                                <span class="font-mono text-slate-800 font-bold">
                                    Rp {{ number_format($d['amount'], 0, ',', '.') }}
                                    <span class="text-slate-400 font-normal">({{ $d['pct'] }}%)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all" style="width: {{ min(100, $d['pct']) }}%; background-color: {{ $d['color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Chart 3: Compensation Composition -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">3. Komposisi Kompensasi (Staf vs Operasional)</h3>
                    <p class="text-xs text-slate-500">Sebaran gaji bersih reguler berdasarkan kelompok jabatan</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($comp['by_group'] ?? [] as $grp)
                        @php
                            $grpPct = $groupTotal > 0 ? round(($grp['amount'] / $groupTotal) * 100, 1) : 0;
                        @endphp
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase text-slate-600">{{ $grp['label'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-mono font-bold text-slate-700">
                                    {{ $grpPct }}%
                                </span>
                            </div>
                            <div class="text-lg font-black text-slate-900 font-mono">
                                Rp {{ number_format($grp['amount'], 0, ',', '.') }}
                            </div>
                            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $grp['label'] === 'Staf' ? 'bg-indigo-600' : 'bg-emerald-600' }}" style="width: {{ $grpPct }}%"></div>
                            </div>
                            <div class="text-[11px] text-slate-500">{{ $grp['records'] }} record periode karyawan</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Chart 4: Employee Count Trends -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">4. Tren Jumlah Karyawan ({{ $payrollData['year'] }})</h3>
                        <p class="text-xs text-slate-500">Jumlah karyawan reguler & pekerja borongan per bulan</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px]">
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-sky-600 inline-block"></span> Reguler</span>
                        <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-teal-400 inline-block"></span> Borongan</span>
                    </div>
                </div>
                <div class="h-44 flex items-end gap-1.5 pt-4 border-b border-slate-200 px-1">
                    @foreach($empTrends as $et)
                        @php
                            $hTot = $maxEmpTrend > 0 ? round(($et['total_employees'] / $maxEmpTrend) * 100, 1) : 0;
                        @endphp
                        <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end" title="{{ $et['name'] }}: {{ $et['regular_employees'] }} Reguler, {{ $et['borongan_workers'] }} Borongan">
                            <span class="text-[9px] font-mono text-slate-500">{{ $et['total_employees'] > 0 ? $et['total_employees'] : '' }}</span>
                            <div class="w-4 sm:w-5 rounded-t bg-sky-600 {{ $et['is_selected_month'] ? 'opacity-100' : 'opacity-35' }}" style="height: {{ max($et['total_employees'] > 0 ? 6 : 0, $hTot) }}%"></div>
                            <span class="text-[10px] font-mono {{ ($selectedMonth === $et['month']) ? 'font-black text-sky-700' : 'text-slate-500' }}">
                                {{ substr($et['name'], 0, 3) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Table 2: Payment Status Breakdown -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Status Pembayaran Payroll ({{ $scopeLabel }})</h3>
                    <p class="text-xs text-slate-500">Pemisahan status Lunas (Paid), Tertunda (Pending), dan Belum Dibayar (Unpaid)</p>
                </div>
                <span class="text-xs font-mono font-bold text-emerald-700">
                    Total Terbayar: Rp {{ number_format($payStatus['totals']['total_paid'] ?? 0, 0, ',', '.') }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-semibold text-[11px]">
                        <tr>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3 text-center text-emerald-700">Paid (Qty / Rp)</th>
                            <th class="px-5 py-3 text-center text-amber-700">Pending (Qty / Rp)</th>
                            <th class="px-5 py-3 text-center text-rose-700">Unpaid (Qty / Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach(['regular' => 'Payroll Reguler', 'borongan' => 'Borongan Trimming', 'thr' => 'THR Karyawan'] as $catKey => $catLabel)
                            @php $st = $payStatus[$catKey] ?? []; @endphp
                            <tr>
                                <td class="px-5 py-3 font-sans font-bold text-slate-800">{{ $catLabel }}</td>
                                <td class="px-5 py-3 text-center text-emerald-700">
                                    {{ $st['paid_count'] ?? 0 }} / Rp {{ number_format($st['paid_amount'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-center text-amber-700">
                                    {{ $st['pending_count'] ?? 0 }} / Rp {{ number_format($st['pending_amount'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-center text-rose-700">
                                    {{ $st['unpaid_count'] ?? 0 }} / Rp {{ number_format($st['unpaid_amount'] ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Table 1: Employee Payroll Summary -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ringkasan Payroll per Karyawan ({{ $scopeLabel }})</h3>
                    <p class="text-xs text-slate-500">Agregasi langsung catatan gaji, tunjangan, potongan, dan THR karyawan</p>
                </div>
                <span class="text-xs font-mono text-slate-500">{{ count($empSummary) }} Karyawan Tercatat</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Karyawan</th>
                            <th class="px-4 py-3">Grup</th>
                            <th class="px-4 py-3 text-center">Periode</th>
                            <th class="px-4 py-3 text-right">Gaji Pokok</th>
                            <th class="px-4 py-3 text-right">Bonus</th>
                            <th class="px-4 py-3 text-right">Tugas</th>
                            <th class="px-4 py-3 text-right">Pot. Absen</th>
                            <th class="px-4 py-3 text-right">Total Net</th>
                            <th class="px-4 py-3 text-right">THR</th>
                            <th class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($empSummary as $emp)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-sans">
                                    <div class="font-bold text-slate-800">{{ $emp['name'] }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $emp['employee_code'] ?? '-' }} • {{ $emp['department'] ?? 'Produksi' }}</div>
                                </td>
                                <td class="px-4 py-3 font-sans uppercase text-[10px] font-bold text-slate-600">{{ $emp['employee_group'] }}</td>
                                <td class="px-4 py-3 text-center text-slate-700">{{ $emp['periods_count'] }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ number_format($emp['total_base_salary'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-indigo-600">{{ number_format($emp['total_bonus'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ number_format($emp['total_duties'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-rose-600">{{ $emp['total_deductions'] > 0 ? '-' . number_format($emp['total_deductions'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700">{{ number_format($emp['total_net_salary'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $emp['total_thr'] > 0 ? number_format($emp['total_thr'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-center font-sans">
                                    @php
                                        $badgeClass = match($emp['payment_status']) {
                                            'paid' => 'bg-emerald-100 text-emerald-800',
                                            'pending' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-rose-100 text-rose-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badgeClass }}">
                                        {{ $emp['payment_status'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-5 py-8 text-center text-slate-400 font-sans">
                                    Belum ada catatan gaji karyawan pada periode yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Table 3: Monthly Payroll Recap -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Rekapitulasi Payroll Bulanan ({{ $scopeLabel }})</h3>
                    <p class="text-xs text-slate-500">Ringkasan biaya reguler, borongan, THR, dan saldo yang belum dibayarkan per bulan</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Bulan</th>
                            <th class="px-4 py-3 text-center">Karyawan</th>
                            <th class="px-4 py-3 text-right">Reguler Tercatat</th>
                            <th class="px-4 py-3 text-right">Borongan</th>
                            <th class="px-4 py-3 text-right">THR</th>
                            <th class="px-4 py-3 text-right">Total Biaya</th>
                            <th class="px-4 py-3 text-right text-emerald-700">Terbayar</th>
                            <th class="px-4 py-3 text-right text-rose-600">Belum Dibayar</th>
                            <th class="px-4 py-3 text-center font-sans">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($monthlyRecap as $mr)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-sans font-bold text-slate-800">{{ $mr['name'] }}</td>
                                <td class="px-4 py-3 text-center text-slate-700">{{ $mr['employee_count'] + $mr['borongan_worker_count'] }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $mr['regular_recorded'] > 0 ? number_format($mr['regular_recorded'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $mr['borongan_payable'] > 0 ? number_format($mr['borongan_payable'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $mr['thr_recorded'] > 0 ? number_format($mr['thr_recorded'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $mr['total_cost'] > 0 ? number_format($mr['total_cost'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-700">{{ $mr['total_paid'] > 0 ? number_format($mr['total_paid'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ $mr['unpaid_balance'] > 0 ? number_format($mr['unpaid_balance'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-3 text-center font-sans text-[11px] uppercase font-bold text-slate-600">
                                    {{ $mr['status'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-8 text-center text-slate-400 font-sans">
                                    Belum ada periode payroll yang diinisialisasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- TAB 5: KOMPARASI TAHUNAN -->
    @if($activeTab === 'comparison')
        @php
            $comparisonList = $comparisonData['comparison'] ?? [];
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden space-y-4">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Perbandingan Kinerja Konsolidasi Lintas Tahun Operasional</h3>
                    <p class="text-xs text-slate-500">Mencakup performa keuangan konsolidasi, biaya operasional Analisa, beban Payroll, THR, dan jumlah karyawan (aktif maupun diarsipkan)</p>
                </div>
                <span class="text-xs font-mono text-slate-500">Total: {{ count($comparisonList) }} Tahun Terdaftar</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs font-mono">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-sans font-semibold text-[11px]">
                        <tr>
                            <th class="px-4 py-3.5">Tahun</th>
                            <th class="px-4 py-3.5 font-sans">Status</th>
                            <th class="px-4 py-3.5 text-right">Omzet (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Gross Margin (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Biaya Ops (Rp)</th>
                            <th class="px-4 py-3.5 text-right text-emerald-700">Beban Payroll (Rp)</th>
                            <th class="px-4 py-3.5 text-center">Karyawan</th>
                            <th class="px-4 py-3.5 text-right">Rata-rata Kompensasi</th>
                            <th class="px-4 py-3.5 text-right text-indigo-700">THR (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Laba Bersih (Rp)</th>
                            <th class="px-4 py-3.5 text-right">Input RM (Kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($comparisonList as $c)
                            @php $cp = $c['payroll'] ?? []; @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-4 font-sans font-black text-slate-900 text-sm">{{ $c['year'] }}</td>
                                <td class="px-4 py-4 font-sans">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $c['is_archived'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $c['is_archived'] ? 'Diarsipkan' : 'Aktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right text-slate-800">{{ $c['financial']['total_omset'] > 0 ? number_format($c['financial']['total_omset'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-4 text-right font-bold text-emerald-600">{{ $c['financial']['total_margin'] > 0 ? number_format($c['financial']['total_margin'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-4 text-right text-amber-600">{{ $c['financial']['total_cost'] > 0 ? number_format($c['financial']['total_cost'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-4 text-right font-semibold text-emerald-700">{{ ($cp['total_payroll_expense'] ?? 0) > 0 ? number_format($cp['total_payroll_expense'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-4 text-center text-slate-700">{{ ($cp['employee_count'] ?? 0) > 0 ? $cp['employee_count'] : '-' }}</td>
                                <td class="px-4 py-4 text-right text-slate-700">{{ ($cp['average_compensation'] ?? 0) > 0 ? number_format($cp['average_compensation'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-4 text-right text-indigo-700">{{ ($cp['thr_total'] ?? 0) > 0 ? number_format($cp['thr_total'], 0, ',', '.') : '-' }}</td>
                                <td class="px-4 py-4 text-right font-black {{ $c['financial']['total_nett'] < 0 ? 'text-rose-600' : 'text-sky-600' }}">
                                    {{ $c['financial']['total_nett'] != 0 ? number_format($c['financial']['total_nett'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-4 text-right text-slate-700">{{ $c['operational']['total_rm_kg'] > 0 ? number_format($c['operational']['total_rm_kg'], 1, ',', '.') : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-5 py-8 text-center text-slate-400 font-sans">
                                    Belum ada tahun operasional yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
