@extends('layouts.app')

@section('title', 'Programme budgétaire')
@section('header', 'Programme budgétaire')

@section('content')
<x-page-header title="Programme budgétaire" description="Intégration et suivi des programmes DBCG par exercice.">
    @can('program.manage')
    <x-slot name="actions">
        <x-btn variant="secondary" icon="plus-sign" :href="route('f01.create')">Créer manuellement</x-btn>
        <x-btn icon="upload-02" :href="route('f01.import.form')">Importer un programme</x-btn>
    </x-slot>
    @endcan
</x-page-header>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Exercice</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Référence DG</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Lignes</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Enveloppe (FCFA)</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Importé le</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($programs as $program)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">{{ $program->exercise_year }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $program->dg_decision_reference ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $program->lines_count }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format($program->enveloppe_total ?? 0, 0, ',', ' ') }}</td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    @php
                        $tones = ['draft' => 'draft', 'validated' => 'brand', 'locked' => 'warning'];
                    @endphp
                    <x-badge :tone="$tones[$program->status] ?? 'neutral'">{{ $program->status }}</x-badge>
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-[12px] text-slate-500 border-l border-slate-100">{{ optional($program->imported_at)->format('d/m/Y H:i') ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                    <a href="{{ route('f01.show', $program) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Ouvrir</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="p-0">
                    <x-empty-state title="Aucun programme pour le moment" description="Importez votre premier programme budgétaire DBCG." icon="invoice-03" :actionLabel="auth()->user()->can('program.manage') ? 'Importer le premier' : null" :actionHref="auth()->user()->can('program.manage') ? route('f01.import.form') : null" />
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($programs->hasPages())
<div class="border-t border-slate-200 px-5 py-3">{{ $programs->links() }}</div>
@endif
@endsection
