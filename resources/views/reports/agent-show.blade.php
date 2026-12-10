@extends('layouts.app')

@section('title', $agent->full_name . ' — Agent')
@section('header', 'Détail agent')

@section('content')
@php
    $etatsFiche = [
        'synchronized' => ['Synchronisé', 'info'],
        'validated' => ['Validé', 'brand'],
        'rejected' => ['Rejeté', 'danger'],
        'draft' => ['Brouillon', 'draft'],
    ];
    $statutsVehicule = [
        'En service' => ['En service', 'success'],
        'En reparation' => ['En réparation', 'warning'],
        'En sortie' => ['En sortie', 'warning'],
        'Sorti' => ['Sorti', 'neutral'],
        'Annule' => ['Annulé', 'danger'],
        'Reforme' => ['Sorti (réformé)', 'neutral'],
        'Cede' => ['Sorti (cédé)', 'neutral'],
    ];
    $currentSort = request('sort', 'collected_at');
    $currentDirection = request('direction', 'desc');
    $baseParams = request()->except(['sort', 'direction', 'page']);
@endphp
<div class="space-y-4">
    <x-page-header :title="$agent->full_name"
                   :description="$agent->username . ($agent->region ? ' · ' . $agent->region : '')"
                   :back="route('reports.agents')" />

    <x-stat-grid :cols="6">
        <x-kpi label="Total collectes" :value="number_format($total, 0, ',', ' ')" />
        <x-kpi label="Synchronisées" :value="number_format($synchronized, 0, ',', ' ')" tone="info" />
        <x-kpi label="Validées" :value="number_format($validated, 0, ',', ' ')" tone="success" />
        <x-kpi label="Rejetées" :value="number_format($rejected, 0, ',', ' ')" tone="danger" />
        <x-kpi label="Taux de rejet" :value="$rejectionRate . '%'" :tone="$rejectionRate < 10 ? 'success' : ($rejectionRate <= 25 ? 'warning' : 'danger')" />
        <x-kpi label="Temps moyen de collecte"
               :value="$avgCollectionTime ? ($avgCollectionTime >= 60 ? floor($avgCollectionTime / 60) . 'h' . ($avgCollectionTime % 60) : $avgCollectionTime . ' min') : '—'" />
    </x-stat-grid>

    <x-card title="Carte des collectes">
        <div id="agentMap" style="height: 360px; z-index: 0;"></div>
        @if(empty($mapData['features']))
            <p class="text-[12px] text-slate-500 mt-2">Aucune donnée de localisation disponible pour cet agent.</p>
        @endif
    </x-card>

    <x-filters search="search" searchPlaceholder="Rechercher par immatriculation, châssis, marque…" :keys="['form_status', 'date_from', 'date_to']">
        <select name="form_status" aria-label="État de la fiche">
            <option value="">État de la fiche : tous</option>
            @foreach($etatsFiche as $value => [$label])
                <option value="{{ $value }}" @selected(request('form_status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 text-[12px] text-slate-500">Du
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="filter-input">
        </label>
        <label class="flex items-center gap-2 text-[12px] text-slate-500">au
            <input type="date" name="date_to" value="{{ $dateTo }}" class="filter-input">
        </label>
    </x-filters>

    <p class="text-[13px] text-slate-500">
        <span class="font-semibold text-slate-900">{{ $vehicles->total() }}</span> véhicule(s) trouvé(s)
    </p>

    @if($vehicles->isEmpty())
        <x-empty-state title="Aucun véhicule trouvé" description="Essayez de modifier vos critères de recherche." icon="truck" />
    @else
        <x-table>
            <thead>
                <tr>
                    @foreach([
                        'registration_number' => 'Immatriculation',
                        'brand' => 'Marque / Modèle',
                        'vehicle_type' => 'Type',
                        'form_status' => 'État de la fiche',
                        'status' => 'Statut véhicule',
                        'collected_at' => 'Date',
                    ] as $sortField => $label)
                        @php
                            $newDirection = ($currentSort === $sortField && $currentDirection === 'asc') ? 'desc' : 'asc';
                            $sortUrl = route('reports.agents.show', array_merge(['user' => $agent->id], $baseParams, ['sort' => $sortField, 'direction' => $newDirection]));
                        @endphp
                        <th><a href="{{ $sortUrl }}">{{ $label }} {{ $currentSort === $sortField ? ($currentDirection === 'asc' ? '↑' : '↓') : '' }}</a></th>
                    @endforeach
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($vehicles as $vehicle)
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('vehicles.show', $vehicle) }}" class="font-semibold text-slate-900 underline decoration-slate-300 hover:decoration-slate-900">{{ $vehicle->registration_number ?: 'Sans immatriculation' }}</a>
                        </td>
                        <td class="whitespace-nowrap">{{ $vehicle->brand }} {{ $vehicle->model }}</td>
                        <td class="whitespace-nowrap">{{ $vehicle->vehicle_type }}</td>
                        <td class="whitespace-nowrap">
                            <x-badge :tone="$etatsFiche[$vehicle->form_status][1] ?? 'neutral'">{{ $etatsFiche[$vehicle->form_status][0] ?? $vehicle->form_status }}</x-badge>
                        </td>
                        <td class="whitespace-nowrap">
                            @if($vehicle->status)
                                <x-badge :tone="$statutsVehicule[$vehicle->status][1] ?? 'neutral'">{{ $statutsVehicule[$vehicle->status][0] ?? $vehicle->status }}</x-badge>
                            @else
                                —
                            @endif
                        </td>
                        <td class="whitespace-nowrap">{{ $vehicle->collected_at?->format('d/m/Y') ?? '—' }}</td>
                        <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('vehicles.show', $vehicle)">Ouvrir</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
            @if($vehicles->hasPages())
                <x-slot name="footer"><div class="w-full">{{ $vehicles->links() }}</div></x-slot>
            @endif
        </x-table>
    @endif
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
    #agentMap { border-radius: 5px; }
    .leaflet-popup-content-wrapper { border-radius: 5px; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
    .leaflet-popup-tip { display: none; }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var map = L.map('agentMap').setView([7.54, -5.55], 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        var geojsonData = @json($mapData);

        if (geojsonData.features && geojsonData.features.length > 0) {
            var statusColors = {
                'validated': '#059669',
                'synchronized': '#d97706',
                'rejected': '#dc2626',
                'draft': '#94a3b8'
            };

            var bounds = [];

            geojsonData.features.forEach(function (feature) {
                var coords = feature.geometry.coordinates;
                var props = feature.properties;
                var color = statusColors[props.form_status] || '#0f172a';
                var latLng = [coords[1], coords[0]];

                bounds.push(latLng);

                var marker = L.circleMarker(latLng, {
                    radius: 6,
                    fillColor: color,
                    color: '#fff',
                    weight: 1,
                    opacity: 1,
                    fillOpacity: 0.85
                }).addTo(map);

                var statusLabels = { 'validated': 'Validé', 'synchronized': 'Synchronisé', 'rejected': 'Rejeté', 'draft': 'Brouillon' };
                var popupContent = '<div style="font-family: Outfit, sans-serif; font-size: 11px; line-height: 1.4; font-weight: 400;">'
                    + '<span style="font-weight: 500;">' + (props.registration_number || '-') + '</span><br>'
                    + '<span style="color: #64748b;">' + ((props.brand || '') + ' ' + (props.model || '')).trim() + '</span><br>'
                    + '<span style="color: ' + color + '; font-weight: 500; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">' + (statusLabels[props.form_status] || props.form_status || '-') + '</span>'
                    + '</div>';

                marker.bindPopup(popupContent);
            });

            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        }
    });
</script>
@endpush
