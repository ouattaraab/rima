@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('header', 'Tableau de bord')

@section('content')
<div class="space-y-4">
    <x-page-header title="Tableau de bord" description="Suivi de la collecte et du parc de véhicules." />

    <x-filters :keys="['structures', 'date_from', 'date_to']">
        <div class="w-full sm:w-72">
            <x-structure-multiselect :structures="$structures" :selected="request('structures', [])" />
        </div>
        <label class="flex items-center gap-2 text-[12px] text-slate-500">Du
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="filter-input">
        </label>
        <label class="flex items-center gap-2 text-[12px] text-slate-500">au
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="filter-input">
        </label>
    </x-filters>

    <x-stat-grid :cols="5">
        <x-kpi label="Total véhicules" :value="number_format($total, 0, ',', ' ')" icon="truck" />
        <x-kpi label="Validées" :value="number_format($validated, 0, ',', ' ')" tone="success" icon="checkmark-circle-02" />
        <x-kpi label="Synchronisées" :value="number_format($synchronized, 0, ',', ' ')" tone="info" icon="database-sync" />
        <x-kpi label="Rejetées" :value="number_format($rejected, 0, ',', ' ')" tone="danger" icon="cancel-circle" />
        <x-kpi label="Brouillons" :value="number_format($draft, 0, ',', ' ')" icon="edit-02" />
    </x-stat-grid>

    @isset($incorporationWidgets)
        <x-incorporation-kpis :widgets="$incorporationWidgets" />
    @endisset

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <x-card title="Répartition par type">
            <div class="flex items-center justify-center" style="height: 260px;">
                <canvas id="typeChart"></canvas>
            </div>
        </x-card>
        <x-card title="Autos par catégorie">
            <div class="flex items-center justify-center" style="height: 260px;">
                <canvas id="categoryChart"></canvas>
            </div>
        </x-card>
        <x-card title="Statut des fiches">
            <div style="height: 260px;">
                <canvas id="statusChart"></canvas>
            </div>
        </x-card>
    </div>

    <x-card title="Carte des collectes">
        <div id="dashboardMap" style="height: 420px; z-index: 0;"></div>
        @if(empty($mapData['features']))
            <p class="text-[12px] text-slate-500 mt-2">Aucune donnée de localisation disponible.</p>
        @endif
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 items-start">
        <div class="lg:col-span-2 min-w-0 space-y-2">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-heading text-[15px] font-bold text-slate-900">Véhicules récents</h3>
                <x-btn size="sm" variant="outline" :href="route('vehicles.index')">Voir tout</x-btn>
            </div>
            @if(count($recentVehicles) === 0)
                <x-empty-state title="Aucun véhicule enregistré" icon="truck" />
            @else
                <x-table>
                    <thead>
                        <tr>
                            <th>Immatriculation</th>
                            <th>Marque</th>
                            <th>Modèle</th>
                            <th>Statut</th>
                            <th>Agent</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentVehicles as $vehicle)
                            @php
                                [$statusLabel, $statusTone] = [
                                    'validated' => ['Validé', 'brand'],
                                    'synchronized' => ['Synchronisé', 'info'],
                                    'rejected' => ['Rejeté', 'danger'],
                                    'draft' => ['Brouillon', 'draft'],
                                ][$vehicle->form_status] ?? [$vehicle->form_status, 'neutral'];
                            @endphp
                            <tr>
                                <td><a href="{{ route('vehicles.show', $vehicle) }}" class="font-semibold text-slate-900 underline decoration-slate-300 hover:decoration-slate-900">{{ $vehicle->registration_number ?: 'Sans immatriculation' }}</a></td>
                                <td>{{ $vehicle->brand }}</td>
                                <td>{{ $vehicle->model }}</td>
                                <td><x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge></td>
                                <td>{{ $vehicle->collector->full_name ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $vehicle->collected_at ? $vehicle->collected_at->format('d/m/Y') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </div>

        <x-card title="Meilleurs agents">
            @forelse($topAgents as $index => $agent)
                <div class="flex items-center gap-3 py-2">
                    <span class="text-[12px] font-bold text-slate-400 w-5 text-right shrink-0">{{ $index + 1 }}</span>
                    <div class="w-7 h-7 rounded-full bg-[#2DB56B] flex items-center justify-center shrink-0">
                        <span class="text-white text-[10px] font-bold">{{ $agent->initials }}</span>
                    </div>
                    <p class="flex-1 min-w-0 text-[13px] font-medium text-slate-900 truncate">{{ $agent->full_name }}</p>
                    <span class="text-[12px] font-semibold text-slate-500">{{ $agent->vehicles_count }}</span>
                </div>
            @empty
                <p class="py-6 text-center text-[13px] text-slate-400">Aucun agent enregistré.</p>
            @endforelse
        </x-card>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
    #dashboardMap { border-radius: 5px; }
    .leaflet-popup-content-wrapper { border-radius: 5px; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
    .leaflet-popup-tip { display: none; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const chartColors = ['#0f172a', '#2DB56B', '#f59e0b', '#6366f1', '#ec4899', '#94a3b8'];

        const byTypeData = @json($byType);
        const typeLabels = Object.keys(byTypeData);
        const typeValues = Object.values(byTypeData);

        if (typeLabels.length > 0) {
            new Chart(document.getElementById('typeChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: typeLabels,
                    datasets: [{ data: typeValues, backgroundColor: chartColors.slice(0, typeLabels.length), borderWidth: 0, hoverOffset: 4 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '65%',
                    plugins: { legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, pointStyleWidth: 8, font: { size: 11, family: 'Outfit' } } } }
                }
            });
        }

        const byCategoryData = @json($byCategory);
        const categoryLabels = Object.keys(byCategoryData);
        const categoryValues = Object.values(byCategoryData);

        if (categoryLabels.length > 0) {
            new Chart(document.getElementById('categoryChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: categoryLabels,
                    datasets: [{ data: categoryValues, backgroundColor: chartColors.slice(0, categoryLabels.length), borderWidth: 0, hoverOffset: 4 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '65%',
                    plugins: { legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, pointStyleWidth: 8, font: { size: 11, family: 'Outfit' } } } }
                }
            });
        }

        const byStatusData = @json($byStatus);
        const statusLabels = Object.keys(byStatusData);
        const statusValues = Object.values(byStatusData);
        const statusLabelMap = { 'validated': 'Validé', 'synchronized': 'Synchronisé', 'rejected': 'Rejeté', 'draft': 'Brouillon' };
        const statusColorMap = { 'validated': '#2DB56B', 'synchronized': '#f59e0b', 'rejected': '#ef4444', 'draft': '#94a3b8' };
        const statusBarColors = statusLabels.map(l => statusColorMap[l.toLowerCase()] || '#94a3b8');
        const statusLabelsFr = statusLabels.map(l => statusLabelMap[l.toLowerCase()] || l);

        if (statusLabels.length > 0) {
            new Chart(document.getElementById('statusChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: statusLabelsFr,
                    datasets: [{ label: 'Fiches', data: statusValues, backgroundColor: statusBarColors, borderRadius: 2, borderSkipped: false, barPercentage: 0.5 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11, family: 'Outfit' } }, grid: { color: '#f1f5f9' } },
                        x: { ticks: { font: { size: 11, family: 'Outfit' } }, grid: { display: false } }
                    }
                }
            });
        }
    });
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var map = L.map('dashboardMap').setView([7.54, -5.55], 7);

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

                var mapStatusLabels = { 'validated': 'Validé', 'synchronized': 'Synchronisé', 'rejected': 'Rejeté', 'draft': 'Brouillon' };
                var popupContent = '<div style="font-family: Outfit, sans-serif; font-size: 11px; line-height: 1.4; font-weight: 400;">'
                    + '<span style="font-weight: 500;">' + (props.registration_number || '-') + '</span><br>'
                    + '<span style="color: #64748b;">' + ((props.brand || '') + ' ' + (props.model || '')).trim() + '</span><br>'
                    + '<span style="color: ' + color + '; font-weight: 500; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">' + (mapStatusLabels[props.form_status] || props.form_status || '-') + '</span>'
                    + '</div>';

                marker.bindPopup(popupContent);
            });

            // Auto-fit map to show all markers
            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        }
    });
</script>
@endpush
