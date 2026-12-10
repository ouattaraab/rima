@extends('layouts.app')

@section('title', 'Valeurs en vigueur')
@section('header', 'Valeurs en vigueur à une date')

@section('content')
<x-page-header title="Valeurs en vigueur"
               :description="'Au ' . \Carbon\Carbon::parse($atDate)->format('d/m/Y') . ' · ' . $rows->count() . ' valeur(s)'" />

@include('f42.partials.nav')

<x-filters :keys="['at_date']">
    <label class="inline-flex items-center gap-2 text-[12px] text-slate-500">
        À la date du
        <input type="date" name="at_date" value="{{ $atDate }}">
    </label>
</x-filters>

@if($rows->isEmpty())
    <x-empty-state title="Aucune valeur en vigueur à cette date" icon="calendar-03" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Référentiel</th>
                <th>Code</th>
                <th>Libellé</th>
                <th>Valeur</th>
                <th>Unité</th>
                <th>Du</th>
                <th>Au</th>
                <th>Propriétaire</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td class="font-semibold whitespace-nowrap">{{ optional($r->referential)->code }}</td>
                    <td class="font-mono whitespace-nowrap">{{ $r->code }}</td>
                    <td>{{ $r->label }}</td>
                    <td class="max-w-[260px] break-all">{{ is_array($r->value_json) ? json_encode($r->value_json, JSON_UNESCAPED_UNICODE) : $r->value_json }}</td>
                    <td>{{ $r->unit ?: '—' }}</td>
                    <td class="whitespace-nowrap">{{ $r->effective_from?->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap">{{ $r->effective_to?->format('d/m/Y') ?: 'Sans fin' }}</td>
                    <td>{{ $r->owner_metier }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
