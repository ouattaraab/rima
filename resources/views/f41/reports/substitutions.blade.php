@extends('layouts.app')

@section('title', 'F41 - Substitutions')
@section('header', 'Correspondance remplacés / substitutions')

@section('content')
<div>
    <x-page-header title="§État 3 — Correspondance remplacés"
                   :description="$chains->count() . ' substitution(s) enregistrée(s)'" />

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Nouveau modèle</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Ancien modèle remplacé</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Grille</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Motif de substitution</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($chains as $m)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">
                        {{ $m->code }}
                        <div class="text-[11px] text-slate-500 font-sans">{{ $m->brand }} {{ $m->model }} {{ $m->version }}</div>
                    </td>
                    <td class="px-4 py-2 font-mono text-[12px] text-rose-600">
                        {{ optional($m->replacedModel)->code ?? '—' }}
                        <div class="text-[11px] text-slate-500 font-sans">{{ optional($m->replacedModel)->brand }} {{ optional($m->replacedModel)->model }}</div>
                    </td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ optional($m->grid)->version }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-700 max-w-[400px]">{{ $m->substitution_motif }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500 whitespace-nowrap">{{ $m->created_at->format('d/m/Y') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucune substitution enregistrée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
