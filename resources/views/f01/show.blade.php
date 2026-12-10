@extends('layouts.app')

@section('title', "Programme {$program->exercise_year}")
@section('header', "Programme {$program->exercise_year}")

@section('content')
@php
    $statuts = ['draft' => ['Brouillon', 'draft'], 'validated' => ['Validé', 'brand'], 'locked' => ['Verrouillé', 'warning']];
    [$libelle, $ton] = $statuts[$program->status] ?? [ucfirst($program->status), 'neutral'];
    $statutsLigne = [
        'draft' => ['Brouillon', 'draft'], 'planned' => ['Planifiée', 'info'], 'in_preparation' => ['En préparation', 'info'],
        'ordered' => ['Commandée', 'warning'], 'delivered' => ['Livrée', 'success'], 'in_service' => ['En service', 'brand'],
        'exited' => ['Sortie', 'neutral'], 'cancelled' => ['Annulée', 'danger'],
    ];
    $natures = ['Vehicule' => 'Véhicule', 'Moto' => 'Moto'];
    $cibles = ['line_create' => 'Ajout de ligne', 'line_update' => 'Ligne modifiée', 'line_delete' => 'Ligne supprimée'];

    $notified = (float) ($program->notified_amount ?? 0);
    $envelope = (float) ($summary['total_envelope'] ?? 0);
    $gap = $envelope - $notified;

    // Ce qu'il reste à faire, en une phrase
    if (! $program->isDraft()) {
        $attendu = $program->isValidated()
            ? 'Aucune action attendue. Toute correction passe par une révision motivée.'
            : 'Aucune action attendue : ce programme n’est plus modifiable.';
    } elseif ($summary['pending_dcgfl'] ?? false) {
        $attendu = 'Des lignes de renouvellement anticipé attendent la validation DCGFL avant que le programme puisse être validé.';
    } elseif ($notified <= 0) {
        $attendu = 'Renseignez le montant notifié (J@DE) : il est obligatoire pour valider le programme.';
    } elseif (abs($gap) > 1) {
        $attendu = 'Corrigez un écart de ' . number_format(abs($gap), 0, ',', ' ') . ' FCFA avant de valider : le total des lignes est '
            . ($gap > 0 ? 'supérieur' : 'inférieur') . ' au budget notifié.';
    } else {
        $attendu = 'Le programme est équilibré : il peut être validé.';
    }
@endphp

<x-page-header :title="'Programme ' . $program->exercise_year"
    :description="'Importé le ' . (optional($program->imported_at)->format('d/m/Y H:i') ?? '—') . ' par ' . ($program->importer?->full_name ?: '—')"
    :back="route('f01.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart-line-data-01" :href="route('f01.reports', $program)">Rapports</x-btn>
        <x-btn variant="secondary" icon="download-02" :href="route('f01.export', $program)">Export Excel</x-btn>
    </x-slot>
</x-page-header>

<div class="space-y-4">
    <x-card>
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <x-badge :tone="$ton">{{ $libelle }}</x-badge>
                <p class="text-[13px] text-slate-700">{{ $attendu }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @can('program.manage')
                    @if ($program->isDraft())
                        <form method="POST" action="{{ route('f01.destroy', $program) }}"
                              data-confirm="Le programme et toutes ses lignes seront supprimés." data-confirm-title="Supprimer le programme ?"
                              data-confirm-label="Supprimer" data-confirm-danger>
                            @csrf @method('DELETE')
                            <x-btn variant="danger-outline" type="submit" icon="delete-02">Supprimer</x-btn>
                        </form>
                        <x-btn variant="outline" icon="edit-02" :href="route('f01.edit', $program)">Modifier</x-btn>
                    @elseif ($program->isValidated())
                        <x-btn icon="refresh" :href="route('f01.revise.form', $program)">Réviser</x-btn>
                    @endif
                @endcan
                @can('program.validate')
                    @if ($program->isDraft())
                        <x-btn icon="tick-02" :href="route('f01.validateForm', $program)">Valider le programme</x-btn>
                    @endif
                @endcan
            </div>
        </div>
    </x-card>

    <x-stat-grid cols="4">
        <x-kpi label="Total lignes" :value="$summary['total_lines']" />
        <x-kpi label="Enveloppe (FCFA)" :value="number_format($summary['total_envelope'], 0, ',', ' ')" />
        <x-kpi label="Montant notifié" :value="number_format($program->notified_amount ?? 0, 0, ',', ' ')" />
        <x-kpi label="Écart notifié / consolidé" :value="number_format(($program->notified_amount ?? 0) - $summary['total_envelope'], 0, ',', ' ')"
               :tone="$notified > 0 && abs($gap) > 1 ? 'danger' : 'default'" />
    </x-stat-grid>

    @if (!empty($program->anomaly_report))
        <x-alert type="warning" title="Rapport d’import">
            {{ $program->anomaly_report['row_count'] }} lignes lues,
            {{ $program->anomaly_report['valid_count'] }} valides,
            {{ $program->anomaly_report['warning_count'] }} avec anomalies non bloquantes,
            {{ $program->anomaly_report['error_count'] }} ignorées pour erreurs bloquantes.
        </x-alert>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-[15px] font-bold text-slate-900">Lignes programmées</h3>
            @foreach (($summary['by_nature'] ?? []) as $n => $c)
                <x-badge tone="neutral">{{ $natures[$n] ?? $n }} : {{ $c }}</x-badge>
            @endforeach
        </div>
        @can('program.manage')
            @if ($program->isDraft())
                <x-btn size="sm" variant="secondary" icon="plus-sign" :href="route('f01.lines.create', $program)">Ajouter une ligne</x-btn>
            @endif
        @endcan
    </div>

    @if ($lines->isEmpty())
        <x-empty-state title="Aucune ligne" description="Ce programme ne contient pas encore de ligne." icon="invoice-03"
            :actionLabel="auth()->user()->can('program.manage') && $program->isDraft() ? 'Ajouter la première' : null"
            :actionHref="auth()->user()->can('program.manage') && $program->isDraft() ? route('f01.lines.create', $program) : null" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Code équip.</th>
                    <th>Nature</th>
                    <th>Cat.</th>
                    <th>Type de besoin</th>
                    <th>Contrat</th>
                    <th>Structure</th>
                    <th>Bénéficiaire</th>
                    <th class="num">Qté</th>
                    <th class="num">PU (FCFA)</th>
                    <th class="num">Enveloppe (FCFA)</th>
                    <th>Trim.</th>
                    <th>Statut</th>
                    <th>Anomalies</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    @php [$libelleLigne, $tonLigne] = $statutsLigne[$line->status] ?? [ucfirst($line->status), 'neutral']; @endphp
                    <tr>
                        <td class="font-semibold whitespace-nowrap">
                            {{ $line->equipment_code }}
                            @if ($line->equipment_code_provisional)
                                <x-badge tone="warning" size="sm">Provisoire</x-badge>
                            @endif
                            @if ($line->requires_dcgfl_validation && !$line->dcgfl_validation_date)
                                <x-badge tone="danger" size="sm">DCGFL requise</x-badge>
                            @endif
                        </td>
                        <td>{{ $natures[$line->nature] ?? $line->nature }}</td>
                        <td>{{ $line->category_code }}</td>
                        <td>{{ ucfirst((string) $line->need_type) }}</td>
                        <td>{{ $line->contract_type }}</td>
                        <td>{{ $line->structure_code }}</td>
                        <td>
                            @if ($line->beneficiary_pool)
                                <em class="text-slate-500">Pool</em>
                            @else
                                {{ $line->beneficiary_matricule ?? '—' }}
                            @endif
                        </td>
                        <td class="num">{{ $line->quantity }}</td>
                        <td class="num whitespace-nowrap">{{ number_format($line->unit_budget, 0, ',', ' ') }}</td>
                        <td class="num whitespace-nowrap">{{ number_format(($line->quantity ?? 1) * ($line->unit_budget ?? 0), 0, ',', ' ') }}</td>
                        <td>T{{ $line->quarter }}</td>
                        <td class="whitespace-nowrap"><x-badge :tone="$tonLigne">{{ $libelleLigne }}</x-badge></td>
                        <td>
                            @if (!empty($line->anomaly_flags))
                                <x-badge tone="warning" title="{{ implode(' | ', $line->anomaly_flags) }}">
                                    <x-icon name="alert-02" size="sm" /> {{ count($line->anomaly_flags) }}
                                </x-badge>
                            @endif
                        </td>
                        <td class="actions">
                            @can('program.manage')
                                @if ($program->isDraft())
                                    <x-btn size="sm" variant="outline" icon="edit-02" :href="route('f01.lines.edit', ['program' => $program, 'line' => $line])">Modifier</x-btn>
                                    <form method="POST" action="{{ route('f01.lines.destroy', ['program' => $program, 'line' => $line]) }}" class="inline"
                                          data-confirm="La ligne {{ $line->equipment_code }} sera retirée du programme." data-confirm-title="Supprimer la ligne ?"
                                          data-confirm-label="Supprimer" data-confirm-danger>
                                        @csrf @method('DELETE')
                                        <x-btn size="sm" variant="danger-outline" type="submit" icon="delete-02">Supprimer</x-btn>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if ($lines->hasPages())
                <x-slot name="footer">{{ $lines->links() }}</x-slot>
            @endif
        </x-table>
    @endif

    @if ($program->revisions_count > 0)
        <x-card :title="'Historique des révisions (' . $program->revisions_count . ')'">
            <div class="divide-y divide-white">
                @foreach ($program->revisions as $rev)
                    <div class="py-2">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[12px] text-slate-500">{{ $rev->created_at?->format('d/m/Y H:i') }} — {{ $rev->author?->full_name ?: 'inconnu' }}</span>
                            <x-badge tone="neutral">{{ $cibles[$rev->target] ?? 'Informations générales' }}</x-badge>
                        </div>
                        <p class="text-[13px] text-slate-700 mt-1">{{ $rev->motif }}</p>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
</div>
@endsection
