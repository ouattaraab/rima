@extends('layouts.app')

@section('title', 'Statistiques carburant')
@section('header', 'Statistiques carburant')

@section('content')
<div class="space-y-5">
    <div class="mb-4">
        <a href="{{ route('fuel.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-500 hover:text-[#1B4F72] transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Retour aux enregistrements
        </a>
    </div>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('fuel.stats') }}" class="border-t border-dashed border-slate-200 pt-5">
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-40">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Du</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="filter-input block w-full">
            </div>
            <div class="w-40">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Au</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="filter-input block w-full">
            </div>
            <div class="w-48">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Direction</label>
                <select name="direction_id" class="filter-input block w-full">
                    <option value="">Toutes</option>
                    @foreach($directions as $dir)
                        <option value="{{ $dir->id }}" @selected(($filters['direction_id'] ?? '') == $dir->id)>{{ $dir->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">Appliquer</button>
        </div>
    </form>

    {{-- Cards resume --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-0 border-t border-dashed border-slate-200 pt-5">
        <div class="p-5">
            <p class="text-[11px] font-medium text-slate-500 uppercase">Total enregistrements</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_records']) }}</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-[11px] font-medium text-slate-500 uppercase">Total litres</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['total_liters'], 0, ',', ' ') }} L</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-[11px] font-medium text-slate-500 uppercase">Cout total</p>
            <p class="text-2xl font-bold text-[#1B4F72] mt-1">{{ number_format($stats['total_cost'], 0, ',', ' ') }} F</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-[11px] font-medium text-slate-500 uppercase">Consommation moyenne</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['avg_consumption_rate'] ? $stats['avg_consumption_rate'] . ' L/100km' : '-' }}</p>
        </div>
    </div>

    {{-- Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Tendance mensuelle --}}
        <div class="border-t border-dashed border-slate-200 pt-5">
            <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Tendance mensuelle des couts</h3>
            <canvas id="costTrendChart" height="200"></canvas>
        </div>

        {{-- Par type de carburant --}}
        <div class="border-t border-dashed border-slate-200 pt-5">
            <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Repartition par type de carburant</h3>
            <canvas id="fuelTypeChart" height="200"></canvas>
        </div>

        {{-- Top vehicules --}}
        <div class="border-t border-dashed border-slate-200 pt-5">
            <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Top 10 vehicules (cout)</h3>
            <canvas id="topVehiclesChart" height="250"></canvas>
        </div>

        {{-- Par source --}}
        <div class="border-t border-dashed border-slate-200 pt-5">
            <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Repartition par source</h3>
            <canvas id="sourceChart" height="200"></canvas>
        </div>
    </div>

    {{-- Tableau par direction --}}
    @if(!empty($byDirection))
    <div class="border-t border-dashed border-slate-200 pt-5">
        <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Consommation par direction</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-4 py-2.5 text-left font-semibold text-slate-600">Direction</th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">Nb pleins</th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">Total litres</th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">Cout total (FCFA)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($byDirection as $dir)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-4 py-2.5 font-medium text-slate-800">{{ $dir['name'] }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ number_format($dir['count']) }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-700 font-medium">{{ number_format($dir['total_liters'], 0, ',', ' ') }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold text-[#1B4F72]">{{ number_format($dir['total_cost'], 0, ',', ' ') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const colors = ['#1B4F72', '#2E86C1', '#27AE60', '#F39C12', '#E74C3C', '#8E44AD', '#16A085', '#D35400', '#2C3E50', '#C0392B'];

    // Tendance mensuelle
    const trends = @json($costTrends);
    if (trends.length > 0) {
        new Chart(document.getElementById('costTrendChart'), {
            type: 'bar',
            data: {
                labels: trends.map(t => t.month),
                datasets: [{
                    label: 'Cout (FCFA)',
                    data: trends.map(t => t.total_cost),
                    backgroundColor: '#1B4F72',
                    borderRadius: 4,
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: v => (v/1000) + 'k' } } } }
        });
    }

    // Par type carburant
    const byFuelType = @json($byFuelType);
    if (byFuelType.length > 0) {
        new Chart(document.getElementById('fuelTypeChart'), {
            type: 'doughnut',
            data: {
                labels: byFuelType.map(f => f.name),
                datasets: [{ data: byFuelType.map(f => f.total_liters), backgroundColor: colors.slice(0, byFuelType.length) }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }

    // Top vehicules
    const topVehicles = @json($topVehicles);
    if (topVehicles.length > 0) {
        new Chart(document.getElementById('topVehiclesChart'), {
            type: 'bar',
            data: {
                labels: topVehicles.map(v => v.registration_number),
                datasets: [{
                    label: 'Cout (FCFA)',
                    data: topVehicles.map(v => v.total_cost),
                    backgroundColor: '#2E86C1',
                    borderRadius: 4,
                }]
            },
            options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { callback: v => (v/1000) + 'k' } } } }
        });
    }

    // Par source
    const bySource = @json($bySource);
    const sourceLabels = {
        'station_interne': 'Station interne', 'station_externe': 'Station externe',
        'carte_carburant': 'Carte carburant', 'cuve': 'Cuve', 'bon_carburant': 'Bon carburant'
    };
    if (bySource.length > 0) {
        new Chart(document.getElementById('sourceChart'), {
            type: 'pie',
            data: {
                labels: bySource.map(s => sourceLabels[s.source] || s.source),
                datasets: [{ data: bySource.map(s => s.total_cost), backgroundColor: colors.slice(0, bySource.length) }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
@endsection
