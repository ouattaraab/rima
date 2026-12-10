@extends('layouts.app')

@section('title', 'Lignes à réorienter')
@section('header', 'Lignes d\'acquisition à réorienter')

@section('content')
<x-page-header title="Lignes à réorienter"
               :description="$rows->count() . ' offre(s) retenue(s) sur un modèle inactif et non commandée(s)'" />

@include('f41.partials.nav')

@if($rows->isEmpty())
    <x-empty-state title="Aucune ligne à réorienter" icon="checkmark-circle-02" />
@else
    <div class="space-y-4">
        <x-alert type="warning">Ces offres doivent être reportées sur un modèle actif avant l'émission de la commande.</x-alert>

        <x-table>
            <thead>
                <tr>
                    <th>Sourcing</th>
                    <th>Modèle inactif</th>
                    <th>Désactivé le</th>
                    <th class="num">Prix retenu HT (FCFA)</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    <tr>
                        <td class="font-mono whitespace-nowrap">{{ $r->sourcing_number ?? substr($r->sourcing_id, 0, 8) }}</td>
                        <td>
                            <span class="font-mono font-semibold">{{ $r->model_code }}</span>
                            <div class="text-[12px] text-slate-500">{{ $r->brand }} {{ $r->model }} {{ $r->version }}</div>
                        </td>
                        <td class="whitespace-nowrap">{{ $r->inactivated_at ? \Carbon\Carbon::parse($r->inactivated_at)->format('d/m/Y') : '—' }}</td>
                        <td class="num">{{ number_format($r->price_ht, 0, ',', ' ') }}</td>
                        <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="url('/f04/' . $r->sourcing_id)">Ouvrir</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    </div>
@endif
@endsection
