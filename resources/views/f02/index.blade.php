@extends('layouts.app')

@section('title', 'Renouvellements')
@section('header', 'Renouvellements')

@section('content')
<x-page-header title="Renouvellement du parc" :description="'Véhicules à renouveler et rapprochement avec le programme budgétaire. Durée d’usage théorique par défaut : ' . $theoreticalUsageMonths . ' mois.'">
    <x-slot name="actions">
        <x-btn variant="secondary" :href="route('f02.early.index')" icon="alert-02">Renouvellements avant échéance</x-btn>
    </x-slot>
</x-page-header>

<x-filters :keys="['horizon']">
    <select name="horizon" aria-label="Horizon d’échéance">
        @foreach (collect(range(1, 24))->push($horizonMonths)->unique()->sort() as $mois)
            <option value="{{ $mois }}" @selected($horizonMonths === $mois)>Horizon : {{ $mois }} mois</option>
        @endforeach
    </select>
</x-filters>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">

    <section class="min-w-0 xl:sticky xl:top-0 xl:max-h-[calc(100vh-9rem)] xl:overflow-y-auto">
        <h3 class="text-[15px] font-bold text-slate-900 mb-2">Véhicules à renouveler ({{ $vehiclesDue->total() }})</h3>
        @if ($vehiclesDue->isEmpty())
            <x-empty-state title="Aucun véhicule à renouveler" description="Aucune échéance dans l’horizon choisi." icon="refresh" />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Véhicule</th>
                        <th>Échéance</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vehiclesDue as $vehicle)
                        <tr>
                            <td>
                                <div class="font-semibold text-slate-900">{{ $vehicle->registration_number ?? $vehicle->temporary_registration ?? '—' }}</div>
                                @php
                                    $directionLabel = $structureLookup[$vehicle->structure_ci] ?? $vehicle->structure_ci
                                        ?? ($structureLookup[$vehicle->user_direction] ?? $vehicle->user_direction)
                                        ?? '—';
                                @endphp
                                <div class="text-[12px] text-slate-500">{{ $vehicle->brand }} {{ $vehicle->model }} · {{ $directionLabel }} · {{ number_format($vehicle->mileage ?? 0, 0, ',', ' ') }} km</div>
                            </td>
                            <td class="whitespace-nowrap">{{ optional($vehicle->theoretical_renewal_date)->format('d/m/Y') ?? '—' }}</td>
                            <td class="actions">
                                @can('renewal.manage')
                                    <x-btn variant="outline" size="sm" :href="route('f02.early.form', $vehicle)">Demande anticipée</x-btn>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                @if ($vehiclesDue->hasPages())
                    <x-slot name="footer">{{ $vehiclesDue->links() }}</x-slot>
                @endif
            </x-table>
        @endif
    </section>

    <section class="min-w-0 xl:sticky xl:top-0 xl:max-h-[calc(100vh-9rem)] xl:overflow-y-auto">
        <h3 class="text-[15px] font-bold text-slate-900 mb-2">Lignes à rapprocher ({{ $linesAwaiting->total() }})</h3>
        @if ($linesAwaiting->isEmpty())
            <x-empty-state title="Aucune ligne à rapprocher" description="Toutes les lignes du programme sont rapprochées." icon="check-list" />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Ligne du programme</th>
                        <th>Livraison</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($linesAwaiting as $line)
                        <tr>
                            <td>
                                <div class="font-semibold text-slate-900">{{ $line->equipment_code }}</div>
                                <div class="text-[12px] text-slate-500">
                                    {{ $line->nature === 'Vehicule' ? 'Véhicule' : $line->nature }} / {{ $line->category_code }}
                                    · Programme {{ optional($line->program)->exercise_year ?? '—' }}
                                    · T{{ $line->quarter ?? '—' }}
                                    · {{ $line->structure_code ?? '—' }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap">{{ optional($line->desired_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                            <td class="actions">
                                @can('renewal.manage')
                                    <x-btn size="sm" variant="outline" icon="refresh" :href="route('f02.match.form', $line)">Rapprocher</x-btn>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                @if ($linesAwaiting->hasPages())
                    <x-slot name="footer">{{ $linesAwaiting->links() }}</x-slot>
                @endif
            </x-table>
        @endif
    </section>

</div>
@endsection
