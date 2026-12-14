@extends('layouts.app')
@section('title', 'Réception conformité')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Réception conformité" description="Fiches de réception des véhicules et motos livrés par les fournisseurs.">
    <x-slot name="actions">
        <x-btn variant="ghost" icon="chart-line-data-01" :href="route('f07.reports.by-period')">Par période</x-btn>
        <x-btn variant="ghost" icon="flag-01" :href="route('f07.reports.reserves')">Réserves</x-btn>
        <x-btn variant="ghost" icon="clock-01" :href="route('f07.reports.delays')">Délais</x-btn>
        <x-btn icon="plus-sign" :href="route('f07.create')">Nouvelle fiche</x-btn>
    </x-slot>
</x-page-header>

<x-filters :keys="['status']">
    <select name="status" class="filter-input" aria-label="Statut">
        <option value="">Statut : tous</option>
        <option value="draft" @selected($status === 'draft')>Brouillon</option>
        <option value="reserved" @selected($status === 'reserved')>Réserves ouvertes</option>
        <option value="validated" @selected($status === 'validated')>Validées</option>
    </select>
</x-filters>

@if($deliveries->isEmpty())
    <x-empty-state title="Aucune fiche de réception" :description="$status ? 'Aucune fiche ne correspond à ce statut.' : 'Enregistrez votre première réception.'" icon="task-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Ligne programme</th>
                <th>Date</th>
                <th>N° BL</th>
                <th>Châssis</th>
                <th>Statut</th>
                <th>Réserves</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($deliveries as $d)
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ optional($d->programLine)->equipment_code ?? optional($d->programLine)->equipment_code_provisional ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ optional($d->delivery_date)->format('d/m/Y') }}</td>
                    <td class="font-mono whitespace-nowrap">{{ $d->delivery_bl_number }}</td>
                    <td class="font-mono whitespace-nowrap">{{ optional($d->vehicle)->chassis_number ?? '—' }}</td>
                    <td>
                        @if($d->status === 'validated')
                            <x-badge tone="brand">Validée</x-badge>
                        @elseif($d->status === 'reserved')
                            <x-badge tone="warning">Réserves</x-badge>
                        @else
                            <x-badge tone="draft">Brouillon</x-badge>
                        @endif
                    </td>
                    <td>
                        @php $openReserves = $d->reserves->where('status', 'open')->count(); @endphp
                        @if($openReserves > 0)
                            <x-badge tone="danger">{{ $openReserves }} {{ $openReserves > 1 ? 'ouvertes' : 'ouverte' }}</x-badge>
                        @else
                            —
                        @endif
                    </td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f07.show', $d)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if($deliveries->hasPages())
            <x-slot name="footer">{{ $deliveries->withQueryString()->links() }}</x-slot>
        @endif
    </x-table>
@endif

@if($eligible->count() > 0)
<div class="mt-6 space-y-2">
    <h3 class="text-[15px] font-bold text-slate-900">Lignes en préparation <span class="text-[12px] font-normal text-slate-500">({{ $eligible->count() }} commandes passées, livraison à enregistrer)</span></h3>
    <x-table>
        <thead>
            <tr>
                <th>Catégorie</th>
                <th>Équipement</th>
                <th>Direction</th>
                <th>Date souhaitée</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($eligible as $line)
                <tr>
                    <td>{{ $line->category_code }}</td>
                    <td class="font-mono">{{ $line->equipment_code ?? '—' }}</td>
                    <td>{{ $line->structure_code ?? $line->user_direction ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ optional($line->desired_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="truck" :href="route('f07.create', ['program_line_id' => $line->id])">Réceptionner</x-btn></td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
</div>
@endif
@endsection
