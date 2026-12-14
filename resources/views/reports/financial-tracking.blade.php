@extends('layouts.app')

@section('title', 'Suivi DFC / DBCG')
@section('header', 'Suivi des activites DFC et DBCG')

@section('content')
<div class="space-y-5">

    {{-- KPIs principaux --}}
    <div class="grid grid-cols-3 gap-0 mb-2">
        <div class="p-5">
            <p class="text-3xl font-bold text-slate-900">{{ number_format($totalSynchronized) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Fiches synchronisees / validees</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-[#2E86C1]">{{ $dfcRate }}%</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Donnees DFC saisies</p>
            <p class="text-[12px] text-slate-500 mt-0.5">{{ number_format($dfcComplete) }} / {{ number_format($totalSynchronized) }}</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-[#D4AC0D]">{{ $dbcgRate }}%</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Donnees DBCG saisies</p>
            <p class="text-[12px] text-slate-500 mt-0.5">{{ number_format($dbcgComplete) }} / {{ number_format($totalSynchronized) }}</p>
        </div>
    </div>

    {{-- Barres de progression --}}
    <div class="border-t border-dashed border-slate-200 pt-5">
        <h3 class="text-[13px] font-semibold text-slate-900 uppercase tracking-wide mb-4">Taux de completion</h3>

        <div class="space-y-4">
            {{-- DFC --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[13px] font-medium text-slate-700">Donnees complementaires DFC</span>
                    <span class="text-[14px] font-bold text-[#2E86C1]">{{ $dfcRate }}%</span>
                </div>
                <div class="w-full bg-slate-100 h-4 overflow-hidden">
                    <div class="bg-[#2E86C1] h-full transition-all duration-500" style="width: {{ min($dfcRate, 100) }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">
                    {{ number_format($dfcComplete) }} fiche(s) avec code IMMO DFC + mode de financement renseignes sur {{ number_format($totalSynchronized) }} synchronisees / validees
                </p>
            </div>

            {{-- DBCG --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[13px] font-medium text-slate-700">Donnees complementaires DBCG</span>
                    <span class="text-[14px] font-bold text-[#D4AC0D]">{{ $dbcgRate }}%</span>
                </div>
                <div class="w-full bg-slate-100 h-4 overflow-hidden">
                    <div class="bg-[#D4AC0D] h-full transition-all duration-500" style="width: {{ min($dbcgRate, 100) }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">
                    {{ number_format($dbcgComplete) }} fiche(s) avec code IMMO DBCG + code equipement renseignes sur {{ number_format($totalSynchronized) }} synchronisees / validees
                </p>
            </div>
        </div>
    </div>

    {{-- Graphique --}}
    <div class="border-t border-dashed border-slate-200 pt-5">
        <h3 class="text-[13px] font-semibold text-slate-900 uppercase tracking-wide mb-4">Comparatif DFC vs DBCG</h3>
        <div style="height: 280px;">
            <canvas id="comparisonChart"></canvas>
        </div>
    </div>

    {{-- Detail par structure avec pagination --}}
    @if($byStructure->isNotEmpty())
    <div class="border-t border-dashed border-slate-200 pt-5" x-data="{
        page: 1,
        perPage: 20,
        get totalPages() { return Math.ceil({{ $byStructure->count() }} / this.perPage); },
        get start() { return (this.page - 1) * this.perPage; },
        get end() { return this.page * this.perPage; }
    }">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-[13px] font-semibold text-slate-900 uppercase tracking-wide">Detail par structure</h3>
            <p class="text-[12px] text-slate-500">{{ $byStructure->count() }} structure(s)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider border-r border-slate-200">Structure</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider border-r border-slate-200">Sync. / Valid.</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider border-r border-slate-200">DFC saisies</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider border-r border-slate-200">Taux DFC</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider border-r border-slate-200">DBCG saisies</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Taux DBCG</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($byStructure as $idx => $str)
                    @php
                        $strDfcRate = $str->total > 0 ? round(($str->dfc_done / $str->total) * 100, 1) : 0;
                        $strDbcgRate = $str->total > 0 ? round(($str->dbcg_done / $str->total) * 100, 1) : 0;
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition" x-show="{{ $idx }} >= start && {{ $idx }} < end">
                        <td class="px-4 py-3 border-r border-slate-200">
                            <div class="text-[13px] font-medium text-slate-900">{{ $str->structure_ci }} - {{ $str->structure_name }}</div>
                            <div class="text-[11px] text-slate-500">({{ $str->direction_name }})</div>
                        </td>
                        <td class="px-4 py-3 text-[13px] text-right text-slate-700 border-r border-slate-200">{{ number_format($str->total) }}</td>
                        <td class="px-4 py-3 text-[13px] text-right text-slate-700 border-r border-slate-200">{{ number_format($str->dfc_done) }}</td>
                        <td class="px-4 py-3 text-center border-r border-slate-200">
                            <div class="flex items-center justify-center gap-2">
                                <div class="w-16 bg-slate-100 h-2 overflow-hidden">
                                    <div class="bg-[#2E86C1] h-full" style="width: {{ min($strDfcRate, 100) }}%"></div>
                                </div>
                                <span class="text-[12px] font-semibold text-[#2E86C1] w-12 text-right">{{ $strDfcRate }}%</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-[13px] text-right text-slate-700 border-r border-slate-200">{{ number_format($str->dbcg_done) }}</td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <div class="w-16 bg-slate-100 h-2 overflow-hidden">
                                    <div class="bg-[#D4AC0D] h-full" style="width: {{ min($strDbcgRate, 100) }}%"></div>
                                </div>
                                <span class="text-[12px] font-semibold text-[#D4AC0D] w-12 text-right">{{ $strDbcgRate }}%</span>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <template x-if="totalPages > 1">
            <div class="flex items-center justify-between px-4 py-3 border-t border-slate-200">
                <p class="text-[12px] text-slate-500">
                    Affichage de <span x-text="start + 1"></span> a <span x-text="Math.min(end, {{ $byStructure->count() }})"></span> sur {{ $byStructure->count() }}
                </p>
                <nav class="flex items-center gap-0.5">
                    <button x-on:click="if (page > 1) page--" :class="page <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-500 hover:bg-slate-100'" class="inline-flex items-center justify-center w-8 h-8 text-[13px]" :disabled="page <= 1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </button>
                    <template x-for="p in totalPages" :key="p">
                        <button x-on:click="page = p" :class="page === p ? 'bg-[#2DB56B] text-white' : 'text-slate-600 hover:bg-slate-100'" class="inline-flex items-center justify-center w-8 h-8 text-[13px] font-medium" x-text="p"></button>
                    </template>
                    <button x-on:click="if (page < totalPages) page++" :class="page >= totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-500 hover:bg-slate-100'" class="inline-flex items-center justify-center w-8 h-8 text-[13px]" :disabled="page >= totalPages">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </nav>
            </div>
        </template>
    </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    new Chart(document.getElementById('comparisonChart'), {
        type: 'bar',
        data: {
            labels: ['DFC', 'DBCG'],
            datasets: [{
                label: 'Saisies',
                data: [{{ $dfcComplete }}, {{ $dbcgComplete }}],
                backgroundColor: ['#2E86C1', '#D4AC0D'],
                borderRadius: 4,
            }, {
                label: 'Restantes',
                data: [{{ $totalSynchronized - $dfcComplete }}, {{ $totalSynchronized - $dbcgComplete }}],
                backgroundColor: ['#D6EAF8', '#FEF9E7'],
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { font: { size: 12 } } },
            },
            scales: {
                x: { stacked: true },
                y: { stacked: true, beginAtZero: true }
            }
        }
    });
});
</script>
@endsection
