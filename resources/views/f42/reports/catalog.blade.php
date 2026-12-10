@extends('layouts.app')

@section('title', 'Catalogue des référentiels')
@section('header', 'Catalogue des référentiels')

@section('content')
@php
    $noms = ['ORG' => 'Organisation', 'VEH' => 'Véhicules', 'STA' => 'Statuts', 'BUD' => 'Budget', 'PAR' => 'Partenaires', 'MOT' => 'Motifs', 'PRM' => 'Paramètres', 'RGL' => 'Règles'];
@endphp

<x-page-header title="Catalogue" :description="$rows->count() . ' référentiel(s), avec propriétaire métier et nombre de valeurs'" />

@include('f42.partials.nav')

@if($rows->isEmpty())
    <x-empty-state title="Aucun référentiel" icon="database" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Famille</th>
                <th>Code</th>
                <th>Libellé</th>
                <th>Propriétaire</th>
                <th class="num">Valeurs</th>
                <th class="num">En vigueur</th>
                <th class="num">Programmées</th>
                <th>Statut</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td>{{ $noms[$r->family] ?? $r->family }}</td>
                    <td class="font-mono font-semibold whitespace-nowrap">{{ $r->code }}</td>
                    <td>{{ $r->label }}</td>
                    <td>{{ $r->owner_direction ?: '—' }}</td>
                    <td class="num">{{ $r->values_total }}</td>
                    <td class="num">
                        @if($r->values_active > 0)
                            {{ $r->values_active }}
                        @else
                            <x-badge tone="danger">Aucune</x-badge>
                        @endif
                    </td>
                    <td class="num">{{ $r->values_scheduled ?: '—' }}</td>
                    <td><x-badge :tone="$r->is_active ? 'success' : 'neutral'">{{ $r->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f42.show', $r)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
