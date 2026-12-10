@extends('layouts.app')

@section('title', 'Historique des versions')
@section('header', 'Historique des versions')

@section('content')
@php
    $statuts = [
        'draft' => ['Brouillon', 'draft'], 'scheduled' => ['Programmée', 'warning'], 'active' => ['En vigueur', 'success'],
        'expired' => ['Échue', 'neutral'], 'inactive' => ['Inactive', 'danger'],
    ];
@endphp

<x-page-header title="Historique des versions"
               :description="$referential ? 'Référentiel ' . $referential->code . ' · ' . $versions->count() . ' version(s)' : 'Toutes les versions des valeurs d\'un référentiel, avec leurs dates d\'effet.'" />

@include('f42.partials.nav')

<x-filters search="value_code" searchPlaceholder="Code de la valeur (facultatif)" :keys="['referential_code']">
    <select name="referential_code" aria-label="Référentiel" class="!max-w-[360px]">
        <option value="">Choisir un référentiel…</option>
        @foreach($referentials as $r)
            <option value="{{ $r->code }}" @selected($referentialCode === $r->code)>{{ $r->code }} — {{ $r->label }}</option>
        @endforeach
    </select>
</x-filters>

@if(!$referential)
    <x-empty-state title="Aucun référentiel sélectionné" description="Choisissez un référentiel pour afficher son historique." icon="search-01" />
@elseif($versions->isEmpty())
    <x-empty-state title="Aucune version trouvée" icon="clock-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Libellé</th>
                <th>Valeur</th>
                <th>Du</th>
                <th>Au</th>
                <th>Statut</th>
                <th>Motif</th>
            </tr>
        </thead>
        <tbody>
            @foreach($versions as $v)
                @php [$libelle, $ton] = $statuts[$v->status] ?? [ucfirst($v->status), 'neutral']; @endphp
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ $v->code }}</td>
                    <td>{{ $v->label }}</td>
                    <td class="max-w-[260px] break-all">{{ is_array($v->value_json) ? json_encode($v->value_json, JSON_UNESCAPED_UNICODE) : $v->value_json }}</td>
                    <td class="whitespace-nowrap">{{ $v->effective_from?->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap">{{ $v->effective_to?->format('d/m/Y') ?: 'Sans fin' }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td class="max-w-[300px] truncate" title="{{ $v->motif }}">{{ $v->motif }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
