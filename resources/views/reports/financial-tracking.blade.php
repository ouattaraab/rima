@extends('layouts.app')

@section('title', 'Suivi DFC / DBCG')
@section('header', 'Suivi des activités DFC et DBCG')

@section('content')
<div class="space-y-4">
    <x-page-header title="Suivi des activités DFC et DBCG" description="Saisie des données financières sur les fiches synchronisées ou validées." />

    <x-stat-grid :cols="3">
        <x-kpi label="Fiches synchronisées / validées" :value="number_format($totalSynchronized, 0, ',', ' ')" icon="check-list" />
        <x-kpi label="Données DFC saisies" :value="$dfcRate . '%'" tone="info"
               :hint="number_format($dfcComplete, 0, ',', ' ') . ' / ' . number_format($totalSynchronized, 0, ',', ' ')" icon="wallet-01" />
        <x-kpi label="Données DBCG saisies" :value="$dbcgRate . '%'" tone="warning"
               :hint="number_format($dbcgComplete, 0, ',', ' ') . ' / ' . number_format($totalSynchronized, 0, ',', ' ')" icon="invoice-03" />
    </x-stat-grid>

    <x-card title="Taux de complétion">
        <div class="space-y-4">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[13px] font-medium text-slate-700">Données complémentaires DFC</span>
                    <span class="text-[14px] font-bold text-[#2E86C1]">{{ $dfcRate }}%</span>
                </div>
                <div class="w-full bg-white rounded-full h-3 overflow-hidden">
                    <div class="bg-[#2E86C1] h-full transition-all duration-500" style="width: {{ min($dfcRate, 100) }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">
                    {{ number_format($dfcComplete, 0, ',', ' ') }} fiche(s) avec code IMMO DFC et mode de financement renseignés sur {{ number_format($totalSynchronized, 0, ',', ' ') }} synchronisées / validées
                </p>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[13px] font-medium text-slate-700">Données complémentaires DBCG</span>
                    <span class="text-[14px] font-bold text-[#D4AC0D]">{{ $dbcgRate }}%</span>
                </div>
                <div class="w-full bg-white rounded-full h-3 overflow-hidden">
                    <div class="bg-[#D4AC0D] h-full transition-all duration-500" style="width: {{ min($dbcgRate, 100) }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">
                    {{ number_format($dbcgComplete, 0, ',', ' ') }} fiche(s) avec code IMMO DBCG et code équipement renseignés sur {{ number_format($totalSynchronized, 0, ',', ' ') }} synchronisées / validées
                </p>
            </div>
        </div>
    </x-card>

    <x-card title="Comparatif DFC / DBCG">
        <div style="height: 280px;">
            <canvas id="comparisonChart"></canvas>
        </div>
    </x-card>

    {{-- Détail par structure avec pagination --}}
    @if($byStructure->isNotEmpty())
    <div class="space-y-2" x-data="{
        page: 1,
        perPage: 20,
        get totalPages() { return Math.ceil({{ $byStructure->count() }} / this.perPage); },
        get start() { return (this.page - 1) * this.perPage; },
        get end() { return this.page * this.perPage; }
    }">
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-heading text-[15px] font-bold text-slate-900">Détail par structure</h3>
            <p class="text-[12px] text-slate-500">{{ $byStructure->count() }} structure(s)</p>
        </div>

        <x-table>
            <thead>
                <tr>
                    <th>Structure</th>
                    <th class="num">Sync. / Valid.</th>
                    <th class="num">DFC saisies</th>
                    <th class="num">Taux DFC</th>
                    <th class="num">DBCG saisies</th>
                    <th class="num">Taux DBCG</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byStructure as $idx => $str)
                @php
                    $strDfcRate = $str->total > 0 ? round(($str->dfc_done / $str->total) * 100, 1) : 0;
                    $strDbcgRate = $str->total > 0 ? round(($str->dbcg_done / $str->total) * 100, 1) : 0;
                @endphp
                <tr x-show="{{ $idx }} >= start && {{ $idx }} < end">
                    <td>
                        <div class="font-medium text-slate-900">{{ $str->structure_ci }} - {{ $str->structure_name }}</div>
                        <div class="text-[11px] text-slate-500">({{ $str->direction_name }})</div>
                    </td>
                    <td class="num">{{ number_format($str->total, 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format($str->dfc_done, 0, ',', ' ') }}</td>
                    <td class="num font-semibold">{{ $strDfcRate }}%</td>
                    <td class="num">{{ number_format($str->dbcg_done, 0, ',', ' ') }}</td>
                    <td class="num font-semibold">{{ $strDbcgRate }}%</td>
                </tr>
                @endforeach
            </tbody>
            @if($byStructure->count() > 20)
            <x-slot name="footer">
                <p class="text-[12px] text-slate-500">
                    Affichage de <span x-text="start + 1"></span> à <span x-text="Math.min(end, {{ $byStructure->count() }})"></span> sur {{ $byStructure->count() }}
                </p>
                <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
                    <button type="button" x-on:click="if (page > 1) page--" :disabled="page <= 1" aria-label="Page précédente" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-600 hover:bg-white disabled:opacity-40 cursor-pointer">
                        <x-icon name="arrow-left-01" size="sm" />
                    </button>
                    <template x-for="p in totalPages" :key="p">
                        <button type="button" x-on:click="page = p" :class="page === p ? 'bg-[#2DB56B] text-white' : 'text-slate-600 hover:bg-white'" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-[13px] font-medium cursor-pointer" x-text="p"></button>
                    </template>
                    <button type="button" x-on:click="if (page < totalPages) page++" :disabled="page >= totalPages" aria-label="Page suivante" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-600 hover:bg-white disabled:opacity-40 cursor-pointer">
                        <x-icon name="arrow-right-01" size="sm" />
                    </button>
                </nav>
            </x-slot>
            @endif
        </x-table>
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
