@extends('layouts.app')

@section('title', 'Avancement par structure')
@section('header', 'Avancement par structure')

@section('content')
<div class="space-y-4" x-data="{ tab: 'direction' }">

    <x-page-header title="Avancement par structure" description="Collecte, validations et rejets par direction et par structure.">
        <x-slot name="actions">
            <x-btn variant="outline" icon="download-02" :href="route('reports.regional.export', ['structures' => $selectedStructures ?? [], 'directions' => $selectedDirections ?? [], 'date_from' => $dateFrom, 'date_to' => $dateTo])">Exporter Excel</x-btn>
        </x-slot>
    </x-page-header>

    <x-filters :keys="['structures', 'directions', 'date_from', 'date_to']" class="relative z-30">
        <div class="w-full sm:w-64">
            <x-structure-multiselect :structures="$structures" :selected="$selectedStructures ?? []" />
        </div>

        {{-- Filtre direction : appliqué à la fermeture de la liste --}}
        <div x-data="{
            open: false,
            selected: {{ json_encode(is_array($selectedDirections ?? []) ? array_values($selectedDirections ?? []) : []) }},
            initial: {{ json_encode(is_array($selectedDirections ?? []) ? array_values($selectedDirections ?? []) : []) }},
            search: '',
            items: {{ $directions->map(fn($d) => ['id' => $d->id, 'l' => $d->code . ' - ' . $d->name, 's' => strtolower($d->code . ' ' . $d->name)])->values()->toJson() }},
            get filtered() {
                if (!this.search) return this.items;
                const q = this.search.toLowerCase();
                return this.items.filter(d => d.s.includes(q));
            },
            toggle(id) {
                const i = this.selected.indexOf(id);
                if (i > -1) this.selected.splice(i, 1);
                else this.selected.push(id);
            },
            has(id) { return this.selected.includes(id); },
            clear() { this.selected = []; },
            apply() {
                const form = this.$root.closest('form[data-auto-submit]');
                if (form && JSON.stringify(this.selected.map(String).sort()) !== JSON.stringify(this.initial.map(String).sort())) {
                    this.$nextTick(() => form.requestSubmit());
                }
            },
            close() {
                if (!this.open) return;
                this.open = false;
                this.search = '';
                this.apply();
            }
        }" class="relative w-full sm:w-64"
           @click.away="close()"
           @keydown.escape.window="close()">
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="directions[]" :value="id">
            </template>
            <div class="relative">
                <input type="text" x-model="search"
                       @focus="open = true" @click="open = true"
                       :placeholder="selected.length ? selected.length + ' direction(s)' : 'Direction : toutes'"
                       aria-label="Direction" class="filter-input w-full pr-8" autocomplete="off">
                <button type="button" x-show="selected.length > 0" x-cloak @click.stop="clear(); if (!open) apply()"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer" title="Effacer" aria-label="Effacer la sélection">
                    <x-icon name="cancel-01" size="sm" />
                </button>
            </div>
            <div x-show="open" x-transition.opacity.duration.150ms
                 class="absolute z-50 mt-1 w-full min-w-[260px] bg-white rounded-md shadow-xl overflow-hidden" x-cloak>
                <div style="max-height: 240px; overflow-y: scroll; overscroll-behavior: contain;" x-on:wheel.stop>
                    <template x-for="item in filtered" :key="item.id">
                        <label class="flex items-center gap-2 px-3 py-1.5 hover:bg-slate-50 cursor-pointer text-[13px] text-slate-700"
                               :class="{ 'bg-emerald-50/60': has(item.id) }">
                            <input type="checkbox" :checked="has(item.id)" @change="toggle(item.id)"
                                   class="w-3.5 h-3.5 text-[#2DB56B] cursor-pointer shrink-0">
                            <span x-text="item.l" class="truncate"></span>
                        </label>
                    </template>
                    <div x-show="filtered.length === 0" class="px-3 py-6 text-center text-[12px] text-slate-400">Aucun résultat</div>
                </div>
                <div class="flex items-center justify-between px-3 py-1.5 bg-slate-50 text-[11px]">
                    <span class="text-slate-500">
                        <span x-text="filtered.length"></span> / <span x-text="items.length"></span>
                        <span x-show="selected.length" class="text-emerald-600 font-semibold ml-1">&bull; <span x-text="selected.length"></span> sél.</span>
                    </span>
                    <button type="button" x-show="selected.length > 0" @click.stop="clear()"
                            class="text-slate-500 hover:text-slate-900 underline cursor-pointer">Effacer</button>
                </div>
            </div>
        </div>

        <label class="flex items-center gap-2 text-[12px] text-slate-500">Du
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="filter-input">
        </label>
        <label class="flex items-center gap-2 text-[12px] text-slate-500">au
            <input type="date" name="date_to" value="{{ $dateTo }}" class="filter-input">
        </label>
    </x-filters>

    <x-stat-grid :cols="4">
        <x-kpi label="Total inventaires" :value="number_format($total, 0, ',', ' ')" hint="Collectes sur la période" />
        <x-kpi label="Validées" :value="number_format($validated, 0, ',', ' ')" hint="Fiches confirmées" tone="success" />
        <x-kpi label="Taux de complétude" :value="$completionRate . '%'" :tone="$completionRate >= 80 ? 'success' : 'default'"
               :hint="$completionRate >= 80 ? 'Objectif atteint' : 'Sous l\'objectif (80 %)'" />
        <x-kpi label="Taux de rejet" :value="$rejectionRate . '%'" :tone="$rejectionRate > 5 ? 'danger' : 'default'"
               :hint="$rejectionRate > 5 ? 'Au-dessus du seuil (5 %)' : 'Sous contrôle'" />
    </x-stat-grid>

    @if($byDirection->count() > 0)
    <x-card title="Véhicules par direction">
        <div class="relative" style="height: {{ max(300, $byDirection->count() * 32 + 80) }}px;">
            <canvas id="directionChart"></canvas>
        </div>
    </x-card>
    @endif

    {{-- Onglets direction / structure --}}
    <div class="flex flex-wrap gap-2" role="tablist">
        @foreach(['direction' => ['Synthèse par direction', $byDirection->count()], 'structure' => ['Détail par structure', $byRegion->count()]] as $key => [$label, $count])
            <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-[#2DB56B] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="h-9 px-4 rounded-full text-[12px] font-bold uppercase tracking-[0.03em] cursor-pointer">
                {{ $label }} ({{ $count }})
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'direction'">
        @if(count($byDirection) === 0)
            <x-empty-state title="Aucune donnée disponible" icon="building-03" />
        @else
        <x-table>
            <thead>
                <tr>
                    <th>Direction</th>
                    <th class="num">Total</th>
                    <th class="num">Validées</th>
                    <th class="num">En attente</th>
                    <th class="num">Rejetées</th>
                    <th class="num">Taux de complétude</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byDirection as $row)
                <tr>
                    <td>
                        <span class="font-medium text-slate-900">{{ $row->direction_code }}</span>
                        <span class="block text-[12px] text-slate-400">{{ $row->direction_name }}</span>
                    </td>
                    <td class="num">{{ $row->total }}</td>
                    <td class="num">{{ $row->validated }}</td>
                    <td class="num">{{ $row->synchronized }}</td>
                    <td class="num">{{ $row->rejected }}</td>
                    <td class="num">{{ $row->total > 0 ? round(($row->validated / $row->total) * 100, 1) : 0 }}%</td>
                </tr>
                @endforeach
            </tbody>
        </x-table>
        @endif
    </div>

    <div x-show="tab === 'structure'" x-cloak>
        @if($byRegion->count() === 0)
            <x-empty-state title="Aucune donnée disponible" icon="building-03" />
        @else
        <x-table>
            <thead>
                <tr>
                    <th>Structure / CI</th>
                    <th class="num">Total</th>
                    <th class="num">Validées</th>
                    <th class="num">En attente</th>
                    <th class="num">Rejetées</th>
                    <th class="num">Taux de complétude</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byRegion as $row)
                <tr>
                    <td>
                        <span class="font-medium text-slate-900">{{ $row->structure_ci }}-{{ $row->structure_name }}</span>
                        @if($row->structure_sigle)
                            <span class="text-[12px] text-slate-400"> ({{ $row->structure_sigle }})</span>
                        @endif
                    </td>
                    <td class="num">{{ $row->total }}</td>
                    <td class="num">
                        @if($row->validated > 0)
                            <a href="{{ route('vehicles.index', ['form_status' => 'validated', 'structures' => [$row->structure_ci]]) }}" class="underline text-[#009845] font-semibold">{{ $row->validated }}</a>
                        @else
                            {{ $row->validated }}
                        @endif
                    </td>
                    <td class="num">{{ $row->synchronized }}</td>
                    <td class="num">
                        @if($row->rejected > 0)
                            <a href="{{ route('vehicles.index', ['form_status' => 'rejected', 'structures' => [$row->structure_ci]]) }}" class="underline text-rose-700 font-semibold">{{ $row->rejected }}</a>
                        @else
                            {{ $row->rejected }}
                        @endif
                    </td>
                    <td class="num">{{ $row->total > 0 ? round(($row->validated / $row->total) * 100, 1) : 0 }}%</td>
                </tr>
                @endforeach
            </tbody>
        </x-table>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if($byDirection->count() > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('directionChart').getContext('2d');
    const labels = @json($byDirection->map(fn($r) => $r->direction_code . ' - ' . $r->direction_name)->values());
    const dataValidated = @json($byDirection->pluck('validated'));
    const dataSynchronized = @json($byDirection->pluck('synchronized'));
    const dataRejected = @json($byDirection->pluck('rejected'));

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Validées',
                    data: dataValidated,
                    backgroundColor: '#2DB56B',
                    borderColor: '#2AAE64',
                    borderWidth: 0,
                    borderRadius: 2,
                },
                {
                    label: 'En attente',
                    data: dataSynchronized,
                    backgroundColor: '#f59e0b',
                    borderColor: '#d97706',
                    borderWidth: 0,
                    borderRadius: 2,
                },
                {
                    label: 'Rejetées',
                    data: dataRejected,
                    backgroundColor: '#ef4444',
                    borderColor: '#dc2626',
                    borderWidth: 0,
                    borderRadius: 2,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: { size: 12, family: 'Outfit' },
                        usePointStyle: true,
                        pointStyle: 'rect',
                        padding: 16,
                    },
                },
                tooltip: {
                    callbacks: {
                        title: function(items) {
                            return items[0].label;
                        },
                    },
                },
            },
            scales: {
                x: {
                    stacked: true,
                    grid: { color: 'rgba(226, 232, 240, 0.5)' },
                    ticks: { font: { size: 11, family: 'Outfit' }, color: '#94a3b8' },
                },
                y: {
                    stacked: true,
                    grid: { display: false },
                    ticks: { font: { size: 12, family: 'Outfit' }, color: '#0f172a' },
                },
            },
        },
    });
});
</script>
@endif
@endpush
