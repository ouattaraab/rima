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

        {{-- Filtre direction : envoyé avec « Appliquer » --}}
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
                this.signaler();
            },
            has(id) { return this.selected.includes(id); },
            clear() { this.selected = []; this.signaler(); },
            signaler() {
                this.$nextTick(() => this.$root.dispatchEvent(new CustomEvent('filtres:change', { bubbles: true })));
            },
            close() {
                if (!this.open) return;
                this.open = false;
                this.search = '';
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
                <button type="button" x-show="selected.length > 0" x-cloak @click.stop="clear()"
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
    @php
        $classement = $byDirection->sortByDesc('total')->values();
        $top = $classement->take(5);
        $maxTotal = max(1, (int) $top->max('total'));
        $sommes = [
            ['Validées', (int) $byDirection->sum('validated'), '#2DB56B'],
            ['En attente', (int) $byDirection->sum('synchronized'), '#f59e0b'],
            ['Rejetées', (int) $byDirection->sum('rejected'), '#ef4444'],
        ];
        $grandTotal = max(1, array_sum(array_column($sommes, 1)));
        $decalage = 0;
    @endphp
    <x-card title="Véhicules par direction" :description="$classement->count() . ' directions · les 5 premières sont affichées'">
        <div class="grid grid-cols-1 md:grid-cols-[210px_minmax(0,1fr)] gap-6 items-center">

            {{-- Répartition globale --}}
            <div class="flex md:flex-col items-center gap-5 md:gap-3">
                <div class="relative w-[132px] h-[132px] shrink-0">
                    <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90" role="img" aria-label="Répartition des véhicules par état">
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#E8ECF2" stroke-width="4.2"/>
                        @foreach($sommes as [$nom, $valeur, $couleur])
                            @if($valeur > 0)
                                @php $part = $valeur / $grandTotal * 100; @endphp
                                <circle cx="18" cy="18" r="15.9155" fill="none" stroke="{{ $couleur }}" stroke-width="4.2"
                                        stroke-dasharray="{{ max($part - 1.2, 0.4) }} {{ 100 - max($part - 1.2, 0.4) }}"
                                        stroke-dashoffset="{{ -$decalage }}"><title>{{ $nom }} : {{ $valeur }}</title></circle>
                                @php $decalage += $part; @endphp
                            @endif
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center leading-tight">
                        <span class="text-[22px] font-bold text-slate-900 tabular-nums">{{ number_format($total, 0, ',', ' ') }}</span>
                        <span class="text-[11px] text-slate-500">véhicules</span>
                    </div>
                </div>
                <ul class="space-y-1 text-[12px] text-slate-600 w-full max-w-[190px]">
                    @foreach($sommes as [$nom, $valeur, $couleur])
                        <li class="flex items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-[2px]" style="background: {{ $couleur }}"></i>{{ $nom }}</span>
                            <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($valeur, 0, ',', ' ') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Les directions les plus chargées --}}
            <div class="min-w-0">
                <ol class="divide-y-2 divide-white">
                    @foreach($top as $row)
                        @php $largeur = round(($row->total / $maxTotal) * 100, 1); @endphp
                        <li class="grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,200px)_minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 py-2">
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold text-slate-900 truncate">{{ $row->direction_code }}</div>
                                <div class="text-[12px] text-slate-500 truncate" title="{{ $row->direction_name }}">{{ $row->direction_name }}</div>
                            </div>
                            <span class="md:order-3 text-[15px] font-bold text-slate-900 tabular-nums text-right">{{ number_format($row->total, 0, ',', ' ') }}</span>
                            <div class="col-span-2 md:col-span-1 md:order-2 h-2 rounded-[3px] bg-slate-100">
                                <div class="flex h-full gap-[2px]" style="width: {{ max($largeur, 1.5) }}%"
                                     title="{{ $row->direction_code }} : {{ $row->validated }} validées, {{ $row->synchronized }} en attente, {{ $row->rejected }} rejetées">
                                    @if($row->validated > 0)<span class="h-full rounded-[3px] bg-[#2DB56B]" style="flex: {{ $row->validated }}"></span>@endif
                                    @if($row->synchronized > 0)<span class="h-full rounded-[3px] bg-[#f59e0b]" style="flex: {{ $row->synchronized }}"></span>@endif
                                    @if($row->rejected > 0)<span class="h-full rounded-[3px] bg-[#ef4444]" style="flex: {{ $row->rejected }}"></span>@endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if($classement->count() > 5)
                    <button type="button" class="mt-2 text-[12px] font-bold uppercase tracking-[0.03em] text-[#009845] hover:underline cursor-pointer"
                            @click="tab = 'direction'; $nextTick(() => document.getElementById('synthese').scrollIntoView({ behavior: 'smooth', block: 'start' }))">
                        Voir les {{ $classement->count() }} directions dans le tableau
                    </button>
                @endif
            </div>
        </div>
    </x-card>
    @endif

    {{-- Onglets direction / structure --}}
    <div id="synthese" class="flex flex-wrap gap-2 scroll-mt-4" role="tablist">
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
