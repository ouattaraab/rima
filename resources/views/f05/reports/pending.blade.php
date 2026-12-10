@extends('layouts.app')

@section('title', 'Quantités restant à commander')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header title="Restant à commander" description="Lignes au sourcing validé sans lettre de commande active." :back="route('f05.index')" />

<div class="space-y-4">
    @if ($totals->isNotEmpty())
        <x-stat-grid :cols="4">
            @foreach ($totals as $t)
                <x-kpi :label="'Exercice ' . $t->exercise_year" :value="$t->pending_count . ' ligne(s)'"
                       :hint="number_format((float) $t->pending_amount, 0, ',', ' ') . ' FCFA'" icon="hourglass" />
            @endforeach
        </x-stat-grid>
    @endif

    @if ($pending->isEmpty())
        <x-empty-state title="Tout a été commandé" description="Toutes les lignes validées ont une lettre de commande active." icon="checkmark-circle-02" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Code équipement</th>
                    <th>Exercice</th>
                    <th class="num">Budget unitaire (FCFA)</th>
                    <th class="num">Qté programmée</th>
                    <th class="num">Qté validée</th>
                    <th>Date cible</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pending as $pl)
                    <tr>
                        <td class="font-mono">{{ $pl->equipment_code }}</td>
                        <td>{{ $pl->program?->exercise_year ?? '—' }}</td>
                        <td class="num">{{ number_format((float) $pl->unit_budget, 0, ',', ' ') }}</td>
                        <td class="num">{{ $pl->quantity }}</td>
                        <td class="num">{{ $pl->sourcing?->validated_quantity ?? '—' }}</td>
                        <td>{{ optional($pl->desired_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                        <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f04.show', $pl->sourcing)">Sourcing</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
            @if ($pending->hasPages())
                <x-slot name="footer">{{ $pending->links() }}</x-slot>
            @endif
        </x-table>
    @endif
</div>
@endsection
