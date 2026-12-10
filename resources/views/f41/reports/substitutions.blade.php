@extends('layouts.app')

@section('title', 'Substitutions de modèles')
@section('header', 'Substitutions de modèles')

@section('content')
<x-page-header title="Substitutions" :description="$chains->count() . ' substitution(s) enregistrée(s)'" />

@include('f41.partials.nav')

@if($chains->isEmpty())
    <x-empty-state title="Aucune substitution enregistrée" icon="refresh" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Nouveau modèle</th>
                <th>Modèle remplacé</th>
                <th>Grille</th>
                <th>Motif</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($chains as $m)
                <tr>
                    <td>
                        <span class="font-mono font-semibold">{{ $m->code }}</span>
                        <div class="text-[12px] text-slate-500">{{ $m->brand }} {{ $m->model }} {{ $m->version }}</div>
                    </td>
                    <td>
                        <span class="font-mono">{{ optional($m->replacedModel)->code ?? '—' }}</span>
                        <div class="text-[12px] text-slate-500">{{ optional($m->replacedModel)->brand }} {{ optional($m->replacedModel)->model }}</div>
                    </td>
                    <td class="whitespace-nowrap">{{ optional($m->grid)->version }}</td>
                    <td class="max-w-[400px]">{{ $m->substitution_motif }}</td>
                    <td class="whitespace-nowrap">{{ $m->created_at->format('d/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
