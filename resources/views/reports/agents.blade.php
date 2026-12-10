@extends('layouts.app')

@section('title', 'Statistiques par agent')
@section('header', 'Statistiques par agent')

@section('content')
@php
    $currentSort = request('sort', 'total');
    $currentDirection = request('direction', 'desc');
    $baseParams = request()->except(['sort', 'direction']);
@endphp
<div class="space-y-4">
    <x-page-header title="Statistiques par agent" description="Collectes, validations et rejets par agent CIDEC." />

    <x-stat-grid :cols="5">
        <x-kpi label="Agents actifs" :value="$agents->count()" icon="user-group" />
        <x-kpi label="Total collectes" :value="number_format($agents->sum('total'), 0, ',', ' ')" icon="truck" />
        <x-kpi label="Synchronisées" :value="number_format($agents->sum('synchronized'), 0, ',', ' ')" tone="info" icon="database-sync" />
        <x-kpi label="Validées" :value="number_format($agents->sum('validated'), 0, ',', ' ')" tone="success" icon="checkmark-circle-02" />
        <x-kpi label="Rejetées" :value="number_format($agents->sum('rejected'), 0, ',', ' ')" tone="danger" icon="cancel-circle" />
    </x-stat-grid>

    <x-filters search="search" searchPlaceholder="Rechercher par nom ou identifiant…" :keys="['date_from', 'date_to']">
        <label class="flex items-center gap-2 text-[12px] text-slate-500">Du
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="filter-input">
        </label>
        <label class="flex items-center gap-2 text-[12px] text-slate-500">au
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="filter-input">
        </label>
    </x-filters>

    @if($agents->isEmpty())
        <x-empty-state title="Aucun agent CIDEC trouvé" description="Essayez de modifier vos critères de recherche." icon="user-group" />
    @else
        <x-table>
            <thead>
                <tr>
                    @foreach([
                        'full_name' => 'Agent',
                        'region' => 'Région',
                        'total' => 'Collectes',
                        'synchronized' => 'Synchronisées',
                        'validated' => 'Validées',
                        'rejected' => 'Rejetées',
                        'rejection_rate' => 'Taux de rejet',
                        'avg_collection_time' => 'Temps moyen',
                        'last_collection' => 'Dernière collecte',
                    ] as $sortField => $label)
                        @php
                            $newDirection = ($currentSort === $sortField && $currentDirection === 'asc') ? 'desc' : 'asc';
                            if ($currentSort !== $sortField) $newDirection = in_array($sortField, ['full_name', 'region', 'last_collection']) ? 'asc' : 'desc';
                            $sortUrl = route('reports.agents', array_merge($baseParams, ['sort' => $sortField, 'direction' => $newDirection]));
                            $isNumeric = !in_array($sortField, ['full_name', 'region', 'last_collection']);
                        @endphp
                        <th class="{{ $isNumeric ? 'num' : '' }}">
                            <a href="{{ $sortUrl }}">{{ $label }} {{ $currentSort === $sortField ? ($currentDirection === 'asc' ? '↑' : '↓') : '' }}</a>
                        </th>
                    @endforeach
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($agents as $agent)
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="font-semibold text-slate-900">{{ $agent->full_name }}</p>
                        <p class="text-[11px] text-slate-400">{{ $agent->username }}</p>
                    </td>
                    <td class="whitespace-nowrap">{{ $agent->region ?? '—' }}</td>
                    <td class="num font-semibold">{{ $agent->total }}</td>
                    <td class="num">{{ $agent->synchronized }}</td>
                    <td class="num">{{ $agent->validated }}</td>
                    <td class="num">{{ $agent->rejected }}</td>
                    <td class="num">
                        @php $rate = $agent->rejection_rate; @endphp
                        <x-badge :tone="$rate < 10 ? 'success' : ($rate <= 25 ? 'warning' : 'danger')">{{ $rate }}%</x-badge>
                    </td>
                    <td class="num whitespace-nowrap">
                        @if($agent->avg_collection_time)
                            @if($agent->avg_collection_time >= 60)
                                {{ floor($agent->avg_collection_time / 60) }}h {{ $agent->avg_collection_time % 60 }}min
                            @else
                                {{ $agent->avg_collection_time }} min
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ $agent->last_collection ?? '—' }}</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('reports.agents.show', $agent->id)">Ouvrir</x-btn></td>
                </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</div>
@endsection
