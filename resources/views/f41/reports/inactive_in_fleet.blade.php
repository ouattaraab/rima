@extends('layouts.app')

@section('title', 'Modèles inactifs au parc')
@section('header', 'Modèles inactifs au parc')

@section('content')
<x-page-header title="Inactifs encore au parc"
               :description="$rows->count() . ' modèle(s) inactif(s), à suivre lors des renouvellements.'" />

<x-alert type="warning" title="Décompte des véhicules indisponible" class="mb-4">
    Les véhicules du parc ne sont pas encore reliés aux modèles de la grille.
</x-alert>

@include('f41.partials.nav')

@if($rows->isEmpty())
    <x-empty-state title="Aucun modèle inactif" icon="truck" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Marque, modèle, version</th>
                <th>Désactivé le</th>
                <th>Motif</th>
                <th class="num">Véhicules rattachés</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ $r->code }}</td>
                    <td>{{ $r->brand }} {{ $r->model }} <span class="text-slate-500">{{ $r->version }}</span></td>
                    <td class="whitespace-nowrap">{{ $r->inactivated_at ? \Carbon\Carbon::parse($r->inactivated_at)->format('d/m/Y') : '—' }}</td>
                    <td class="max-w-[300px] truncate" title="{{ $r->inactivation_motif }}">{{ $r->inactivation_motif ?: '—' }}</td>
                    <td class="num">
                        @if($r->vehicle_count === null)
                            <span class="text-slate-400">—</span>
                        @elseif($r->vehicle_count > 0)
                            <x-badge tone="warning">{{ $r->vehicle_count }} véhicule(s)</x-badge>
                        @else
                            0
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
