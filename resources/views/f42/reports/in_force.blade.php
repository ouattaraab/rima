@extends('layouts.app')

@section('title', 'F42 - Valeurs en vigueur')
@section('header', 'Valeurs en vigueur à une date')

@section('content')
<div>
    <x-page-header title="§État 2 — Valeurs en vigueur"
                   :description="'Au ' . \Carbon\Carbon::parse($atDate)->format('d/m/Y') . ' · ' . $rows->count() . ' valeur(s) actives'">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <label class="text-[12px] text-slate-500">À la date :</label>
                <input type="date" name="at_date" value="{{ $atDate }}"
                       onchange="this.form.submit()"
                       class="rounded-lg border-slate-200 text-[13px]">
            </form>
        </x-slot>
    </x-page-header>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Référentiel</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code valeur</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Libellé</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Valeur</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Unité</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Effet du</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">au</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Propriétaire</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $r)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 text-[12px] font-medium text-slate-700">{{ optional($r->referential)->code }}</td>
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $r->code }}</td>
                    <td class="px-4 py-2 text-[13px] text-slate-700">{{ $r->label }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-600">{{ is_array($r->value_json) ? json_encode($r->value_json) : $r->value_json }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $r->unit ?: '—' }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $r->effective_from?->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $r->effective_to?->format('d/m/Y') ?: '∞' }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $r->owner_metier }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucune valeur en vigueur à cette date.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
