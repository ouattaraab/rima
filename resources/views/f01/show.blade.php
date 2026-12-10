@extends('layouts.app')

@section('title', "Programme {$program->exercise_year}")
@section('header', "Programme {$program->exercise_year}")

@section('content')
<x-page-header title="Programme {{ $program->exercise_year }}" description="Statut : {{ $program->status }} - importe le {{ optional($program->imported_at)->format('d/m/Y H:i') }} par {{ $program->importer?->full_name ?: '—' }}" :back="route('f01.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart" :href="route('f01.reports', $program)">Rapports</x-btn>
        <x-btn variant="secondary" icon="download-02" :href="route('f01.export', $program)">Export Excel</x-btn>
        @can('program.manage')
            @if ($program->isDraft())
                <x-btn variant="secondary" icon="edit-02" :href="route('f01.edit', $program)">Modifier</x-btn>
                <form method="POST" action="{{ route('f01.destroy', $program) }}" onsubmit="return confirm('Confirmer la suppression du programme (logique) ? Toutes les lignes seront egalement supprimees.')" class="inline">
                    @csrf @method('DELETE')
                    <x-btn variant="danger-outline" type="submit">Supprimer</x-btn>
                </form>
            @elseif ($program->isValidated())
                <x-btn variant="secondary" icon="refresh" :href="route('f01.revise.form', $program)">Reviser</x-btn>
            @endif
        @endcan
        @can('program.validate')
            @if ($program->isDraft())
                <x-btn icon="tick-02" :href="route('f01.validateForm', $program)">Valider le programme</x-btn>
            @endif
        @endcan
    </x-slot>
</x-page-header>

@if (session('success'))
    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-[13px] text-green-800">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">{{ session('error') }}</div>
@endif

<x-stat-grid cols="4" class="mb-6">
    <x-kpi label="Total lignes" :value="$summary['total_lines']" />
    <x-kpi label="Enveloppe (FCFA)" :value="number_format($summary['total_envelope'], 0, ',', ' ')" />
    <x-kpi label="Montant notifie" :value="number_format($program->notified_amount ?? 0, 0, ',', ' ')" />
    <x-kpi label="Ecart notifie / consolide" :value="number_format(($program->notified_amount ?? 0) - $summary['total_envelope'], 0, ',', ' ')" />
</x-stat-grid>

@if (!empty($program->anomaly_report))
    <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-[13px] text-slate-700">
        <strong class="text-amber-700">Rapport d'import :</strong>
        {{ $program->anomaly_report['row_count'] }} lignes lues,
        {{ $program->anomaly_report['valid_count'] }} valides,
        {{ $program->anomaly_report['warning_count'] }} avec anomalies non bloquantes,
        {{ $program->anomaly_report['error_count'] }} ignorees pour erreurs bloquantes.
    </div>
@endif

@if ($summary['pending_dcgfl'] ?? false)
    <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
        <strong>CT-F01-08 :</strong> au moins une ligne necessite une validation DCGFL (renouvellement anticipe).
        Le programme ne peut etre valide tant que ces lignes ne sont pas validees (RG-F02-06).
    </div>
@endif

{{-- CT-F01-03 (CDC p.22) : bannière bloquante si écart consolidé vs notifié --}}
@php
    $notified = (float) ($program->notified_amount ?? 0);
    $envelope = (float) ($summary['total_envelope'] ?? 0);
    $gap = $envelope - $notified;
@endphp
@if ($program->isDraft() && abs($gap) > 1 && $notified > 0)
    <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
        <strong>CT-F01-03 :</strong> le total consolide
        ({{ number_format($envelope, 0, ',', ' ') }} FCFA)
        {{ $envelope > $notified ? 'depasse' : 'est inferieur a' }}
        le budget notifie
        ({{ number_format($notified, 0, ',', ' ') }} FCFA).
        Ecart : <strong>{{ number_format(abs($gap), 0, ',', ' ') }} FCFA</strong>.
        Corrigez les lignes ou les montants a l'origine de l'ecart budgetaire avant de valider le programme.
    </div>
@elseif ($program->isDraft() && $notified <= 0)
    <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-[13px] text-amber-800">
        <strong>CT-F01-03 :</strong> le montant notifie (J@DE) n'est pas renseigne.
        Il est obligatoire pour valider le programme (BPMN F01 p.22).
    </div>
@endif

<div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200">
    <p class="text-[13px] font-semibold text-slate-900">Lignes programmees</p>
    <div class="flex items-center gap-3">
        <span class="text-[11px] text-slate-500">
            Nature :
            @foreach (($summary['by_nature'] ?? []) as $n => $c)
                <span class="ml-2 text-slate-700 font-medium">{{ $n }}: {{ $c }}</span>
            @endforeach
        </span>
        @can('program.manage')
            @if ($program->isDraft())
                <x-btn size="sm" icon="plus-sign" :href="route('f01.lines.create', $program)">Ajouter une ligne</x-btn>
            @endif
        @endcan
    </div>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Code equip.</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Nature</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Cat.</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Type besoin</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Contrat</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Structure</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Beneficiaire</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Qte</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">PU (FCFA)</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Enveloppe (FCFA)</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Trim.</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Anomalies</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($lines as $line)
            <tr class="hover:bg-slate-50/50 transition-colors @if ($line->equipment_code_provisional) bg-amber-50/30 @endif">
                <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">
                    {{ $line->equipment_code }}
                    @if ($line->equipment_code_provisional)
                        <span class="text-amber-600" title="Code provisoire">*</span>
                    @endif
                    @if ($line->requires_dcgfl_validation && !$line->dcgfl_validation_date)
                        <span class="text-rose-600 ml-1" title="Validation DCGFL requise (CT-F01-08)">!</span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->nature }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->category_code }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->need_type }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->contract_type }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->structure_code }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[12px] border-l border-slate-100">
                    @if ($line->beneficiary_pool)
                        <em class="text-slate-400">Pool</em>
                    @else
                        <span class="text-slate-700">{{ $line->beneficiary_matricule ?? '-' }}</span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $line->quantity }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format($line->unit_budget, 0, ',', ' ') }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format(($line->quantity ?? 1) * ($line->unit_budget ?? 0), 0, ',', ' ') }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">T{{ $line->quarter }}</td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    <x-badge tone="neutral">{{ $line->status }}</x-badge>
                </td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    @if (!empty($line->anomaly_flags))
                        <span class="text-amber-600 text-[12px] font-medium" title="{{ implode(' | ', $line->anomaly_flags) }}">
                            <x-icon name="alert-02" size="sm" class="inline" /> {{ count($line->anomaly_flags) }}
                        </span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                    @can('program.manage')
                        @if ($program->isDraft())
                            <a href="{{ route('f01.lines.edit', ['program' => $program, 'line' => $line]) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline mr-2">Editer</a>
                            <form method="POST" action="{{ route('f01.lines.destroy', ['program' => $program, 'line' => $line]) }}" onsubmit="return confirm('Supprimer la ligne {{ $line->equipment_code }} ?')" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[12px] text-rose-500 hover:text-rose-700 underline">Suppr.</button>
                            </form>
                        @endif
                    @endcan
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="14" class="p-6 text-center text-[13px] text-slate-400">
                    Aucune ligne. @can('program.manage') @if($program->isDraft()) <a href="{{ route('f01.lines.create', $program) }}" class="text-[#2DB56B] underline">Ajouter la premiere</a>. @endif @endcan
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($lines->hasPages())
<div class="border-t border-slate-200 px-5 py-3">{{ $lines->links() }}</div>
@endif

@if ($program->revisions_count > 0)
    <div class="mt-10">
        <h3 class="text-[13px] font-semibold text-slate-900 mb-3 border-b border-slate-200 pb-3">Historique des revisions ({{ $program->revisions_count }})</h3>
        <div class="divide-y divide-slate-200">
            @foreach ($program->revisions as $rev)
                <div class="py-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[12px] text-slate-500">{{ $rev->created_at?->format('d/m/Y H:i') }} - {{ $rev->author?->full_name ?: 'inconnu' }}</span>
                        <x-badge tone="neutral">{{ $rev->target }}</x-badge>
                    </div>
                    <p class="text-[13px] text-slate-700 mt-1">{{ $rev->motif }}</p>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
