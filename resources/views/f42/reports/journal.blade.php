@extends('layouts.app')

@section('title', 'Journal des modifications')
@section('header', 'Journal des modifications')

@section('content')
@php
    $actions = ['create' => ['Création', 'success'], 'update' => ['Modification', 'info'], 'deactivate' => ['Désactivation', 'danger']];
@endphp

<x-page-header title="Journal des modifications" :description="$versions->total() . ' événement(s)'">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f42.reports.journal', array_merge(request()->all(), ['export' => 'csv']))">Export CSV</x-btn>
    </x-slot>
</x-page-header>

@include('f42.partials.nav')

<x-filters :keys="['referential_code', 'from', 'to']">
    <select name="referential_code" aria-label="Référentiel">
        <option value="">Référentiel : tous</option>
        @foreach($referentials as $r)
            <option value="{{ $r->code }}" @selected($referentialCode === $r->code)>{{ $r->code }}</option>
        @endforeach
    </select>
    <label class="inline-flex items-center gap-2 text-[12px] text-slate-500">Du <input type="date" name="from" value="{{ $from }}"></label>
    <label class="inline-flex items-center gap-2 text-[12px] text-slate-500">au <input type="date" name="to" value="{{ $to }}"></label>
</x-filters>

@if($versions->isEmpty())
    <x-empty-state title="Aucun événement" description="Aucune modification ne correspond à cette sélection." icon="clock-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Action</th>
                <th>Référentiel</th>
                <th>Valeur</th>
                <th>Auteur</th>
                <th>Motif</th>
            </tr>
        </thead>
        <tbody>
            @foreach($versions as $v)
                @php [$libelle, $ton] = $actions[$v->change_type] ?? [ucfirst($v->change_type), 'neutral']; @endphp
                <tr>
                    <td class="whitespace-nowrap">{{ $v->changed_at?->format('d/m/Y H:i') }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>{{ optional(optional($v->referentialValue)->referential)->code }}</td>
                    <td class="font-mono whitespace-nowrap">{{ optional($v->referentialValue)->code }}</td>
                    <td>{{ optional($v->changer)->full_name ?? '—' }}</td>
                    <td class="max-w-[400px] truncate" title="{{ $v->motif }}">{{ $v->motif }}</td>
                </tr>
            @endforeach
        </tbody>
        @if($versions->hasPages())
            <x-slot name="footer">{{ $versions->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
