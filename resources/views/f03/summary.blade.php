@extends('layouts.app')

@section('title', 'Cumul besoins hors budget')
@section('header', 'Cumul besoins hors budget')

@section('content')
<x-page-header
    title="Cumul besoins hors budget validés"
    description="CDC F03 États et reporting : montant cumulé par exercice et par direction (besoins validés)."
>
    <x-slot name="actions">
        <x-btn variant="secondary" icon="arrow-left" :href="route('f03.index')">Retour au registre</x-btn>
        <x-btn variant="secondary" icon="download" :href="route('f03.export', request()->only('year'))">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<form method="GET" action="{{ route('f03.summary') }}" class="flex flex-wrap items-end gap-3 mb-6">
    <div>
        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Exercice</label>
        <select name="year" class="filter-input text-[13px]">
            <option value="">— Tous —</option>
            @foreach ($yearsList as $y)
                <option value="{{ $y }}" @selected((string) $year === (string) $y)>{{ $y }}</option>
            @endforeach
        </select>
    </div>
    <x-btn type="submit" variant="secondary" size="sm" icon="filter">Filtrer</x-btn>
    @if ($year)
        <x-btn variant="secondary" size="sm" :href="route('f03.summary')">Réinitialiser</x-btn>
    @endif
</form>

<div class="grid grid-cols-2 md:grid-cols-4 gap-0 border-t border-b border-slate-200 mb-6">
    <div class="p-4 border-l border-dashed border-slate-200 first:border-l-0">
        <p class="text-3xl font-bold text-[#2DB56B]">{{ number_format((int) $totals['nb'], 0, ',', ' ') }}</p>
        <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Demandes validées</p>
    </div>
    <div class="p-4 border-l border-dashed border-slate-200">
        <p class="text-3xl font-bold text-slate-900">{{ number_format((float) $totals['total'], 0, ',', ' ') }}</p>
        <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Montant total (FCFA)</p>
    </div>
    <div class="p-4 border-l border-dashed border-slate-200">
        <p class="text-3xl font-bold text-slate-900">{{ $rows->groupBy('exercise_year')->count() }}</p>
        <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Exercices couverts</p>
    </div>
    <div class="p-4 border-l border-dashed border-slate-200">
        <p class="text-3xl font-bold text-slate-900">{{ $rows->pluck('requesting_direction')->unique()->count() }}</p>
        <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Directions concernées</p>
    </div>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Exercice</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Direction</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Nb demandes</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Montant cumulé (FCFA)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $row)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">{{ $row->exercise_year }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $row->requesting_direction ?: '-' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((int) $row->nb, 0, ',', ' ') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] font-semibold text-slate-900 border-l border-slate-100">{{ number_format((float) $row->total, 0, ',', ' ') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-5 py-8 text-center text-[13px] text-slate-400">Aucun besoin hors budget validé sur ce périmètre.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($rows->isNotEmpty())
            <tfoot class="bg-slate-50/50 border-t-2 border-slate-200">
                <tr>
                    <td colspan="2" class="px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Total</td>
                    <td class="px-5 py-3 text-right text-[13px] font-semibold text-slate-900 border-l border-slate-100">{{ number_format((int) $totals['nb'], 0, ',', ' ') }}</td>
                    <td class="px-5 py-3 text-right text-[13px] font-semibold text-slate-900 border-l border-slate-100">{{ number_format((float) $totals['total'], 0, ',', ' ') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
@endsection
