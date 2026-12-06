@extends('layouts.app', [
    'title' => 'Payroll ' . $monthlyWorkspace->name . ' ' . $opYear->year . ' — Dadhen Mandiri',
    'fullHeightMain' => true,
    'workspaceHeading' => $monthlyWorkspace->name . ' ' . $opYear->year,
])

@section('content')
<div class="flex-1 flex flex-col min-h-0 min-w-0 bg-[#F5F7FA]">
    @livewire('payroll-workspace', ['periodId' => $period->id, 'activeTab' => $activeTab])
</div>
@endsection
