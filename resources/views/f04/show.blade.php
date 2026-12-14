@extends('layouts.app')

@section('title', 'Sourcing ' . ($sourcing->programLine->equipment_code ?? ''))
@section('header', 'Sourcing véhicules')

@section('content')
@php
    $brouillon = $sourcing->status === 'draft';
    $assez = $sourcing->offers->count() >= $minOffers;
    $retenue = $sourcing->offers->contains(fn ($o) => $o->is_retained);
    $ecartHorsSeuil = abs((float) ($sourcing->budgetary_price_variance ?? 0)) > $varianceThreshold;

    if (! $brouillon) {
        $attendu = 'Établir la lettre de commande.';
    } elseif (! $assez) {
        $attendu = 'Saisir encore ' . ($minOffers - $sourcing->offers->count()) . ' offre(s) comparative(s) (minimum ' . $minOffers . ').';
    } elseif (! $retenue) {
        $attendu = 'Retenir une offre.';
    } else {
        $attendu = 'Valider le sourcing en séance DLA, DCGFL et DBCG.';
    }
@endphp

<x-page-header
    :title="'Sourcing ' . ($sourcing->programLine->equipment_code ?? '—')"
    :description="'Budget unitaire : ' . number_format((float) ($sourcing->programLine->unit_budget ?? 0), 0, ',', ' ') . ' FCFA'"
    :back="route('f04.index')">
    <x-slot name="actions">
        @if ($brouillon)
            @can('sourcing.manage')
                <x-btn variant="ghost" icon="edit-02" :href="route('f04.edit', $sourcing)">Modifier</x-btn>
                <x-btn :variant="$assez ? 'secondary' : 'primary'" icon="plus-sign" :href="route('f04.offers.create', $sourcing)">Ajouter une offre</x-btn>
            @endcan
            @can('sourcing.validate')
                <x-btn :variant="$assez ? 'primary' : 'secondary'" icon="checkmark-circle-02" :href="route('f04.validateForm', $sourcing)">Valider le sourcing</x-btn>
            @endcan
        @else
            <x-btn variant="secondary" icon="download-02" :href="route('f04.reports.comparison.export', $sourcing)">Comparatif CSV</x-btn>
            <x-btn variant="secondary" icon="file-01" :href="route('f04.reports.synthesis.download', $sourcing)">Synthèse Word</x-btn>
            @can('order.manage')
                <x-btn icon="plus-sign" :href="route('f05.create')">Lettre de commande</x-btn>
            @endcan
        @endif
    </x-slot>
</x-page-header>

<div class="space-y-4">
    <div class="prima-card flex flex-wrap items-center gap-3 px-4 py-3">
        @if ($brouillon)
            <x-badge tone="draft">Brouillon</x-badge>
        @else
            <x-badge tone="brand">Validé</x-badge>
        @endif
        <p class="text-[13px] text-slate-700">Action attendue : <strong class="text-slate-900">{{ $attendu }}</strong></p>
    </div>

    @if ($errors->any())
        <x-alert type="danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <x-stat-grid :cols="3">
        <x-kpi label="Offres saisies" :value="$sourcing->offers->count() . ' / ' . $minOffers"
            :tone="$assez ? 'success' : 'warning'" :hint="$assez ? null : 'Minimum non atteint'" icon="search-01" />
        <x-kpi label="Prix retenu HT" :value="number_format((float) $sourcing->retained_price, 0, ',', ' ') . ' FCFA'" icon="money-03" />
        <x-kpi label="Écart avec le budget"
            :value="is_null($sourcing->budgetary_price_variance) ? '—' : number_format((float) $sourcing->budgetary_price_variance, 2, ',', ' ') . ' %'"
            :tone="$ecartHorsSeuil ? 'danger' : 'default'"
            :hint="$ecartHorsSeuil ? 'Seuil de ±' . $varianceThreshold . ' % dépassé' : null"
            icon="percent-circle" />
    </x-stat-grid>

    <h3 class="font-heading text-[15px] font-bold text-slate-900">Offres comparatives</h3>

    @if ($sourcing->offers->isEmpty())
        <x-empty-state title="Aucune offre saisie" :description="'Ajoutez au moins ' . $minOffers . ' offres pour pouvoir valider ce sourcing.'" icon="search-01" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Concessionnaire</th>
                    <th>Modèle</th>
                    <th class="num">Prix HT</th>
                    <th class="num">Prix TTC</th>
                    <th class="num">Délai (sem.)</th>
                    <th class="num">Garantie</th>
                    <th>Pièces jointes</th>
                    <th>Choix</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sourcing->offers as $o)
                    <tr>
                        <td class="font-semibold">{{ $o->options_json['dealer_name'] ?? '—' }}</td>
                        <td class="font-mono">{{ $o->model_code }}</td>
                        <td class="num">{{ number_format((float) $o->price_ht, 0, ',', ' ') }}</td>
                        <td class="num">{{ $o->price_ttc ? number_format((float) $o->price_ttc, 0, ',', ' ') : '—' }}</td>
                        <td class="num">{{ $o->delivery_lead_weeks ?? '—' }}</td>
                        <td class="num">{{ $o->warranty_duration_months ? $o->warranty_duration_months . ' mois' : '—' }}</td>
                        <td>{{ implode(', ', array_filter([$o->offer_path ? 'Offre' : null, $o->pro_forma_path ? 'Pro forma' : null, $o->technical_sheet_path ? 'Fiche technique' : null])) ?: '—' }}</td>
                        <td>@if ($o->is_retained)<x-badge tone="brand">Retenue</x-badge>@endif</td>
                        <td class="actions">
                            @if ($brouillon)
                                @can('sourcing.manage')
                                    @if (! $o->is_retained)
                                        <x-btn size="sm" variant="secondary" icon="checkmark-circle-02" :href="route('f04.offers.retainForm', [$sourcing, $o])">Retenir</x-btn>
                                    @endif
                                    <x-btn size="sm" variant="outline" icon="edit-02" :href="route('f04.offers.edit', [$sourcing, $o])">Modifier</x-btn>
                                    @if (! $o->is_retained)
                                        <form action="{{ route('f04.offers.destroy', [$sourcing, $o]) }}" method="POST" class="inline"
                                              data-confirm="L'offre et ses pièces jointes seront retirées du comparatif." data-confirm-title="Supprimer cette offre ?" data-confirm-label="Supprimer" data-confirm-danger>
                                            @csrf @method('DELETE')
                                            <x-btn size="sm" variant="danger-outline" icon="delete-02" type="submit">Supprimer</x-btn>
                                        </form>
                                    @endif
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif

    @if (! $brouillon)
        @php
            $byDir = ['DLA' => [], 'DCGFL' => [], 'DBCG' => []];
            foreach ($sourcing->validation_participants ?? [] as $p) {
                if (is_array($p) && ! empty($p['direction'])) {
                    $byDir[$p['direction']][] = $p['name'] ?? ($p['user_id'] ?? '—');
                } elseif (is_string($p)) {
                    $byDir['DLA'][] = $p; // ancien format libre — à vider progressivement
                }
            }
        @endphp
        <x-card title="Validation">
            <dl class="prima-dl">
                <div><dt>Date de la séance</dt><dd>{{ $sourcing->validation_session_date?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Validé par</dt><dd>{{ $sourcing->validator?->full_name ?? '—' }} {{ $sourcing->validated_at ? '· ' . $sourcing->validated_at->format('d/m/Y H:i') : '' }}</dd></div>
                <div><dt>Quantité validée</dt><dd>{{ $sourcing->validated_quantity ?? '—' }} / {{ $sourcing->programLine->quantity ?? '—' }}</dd></div>
                @foreach ($byDir as $direction => $names)
                    <div><dt>Représentants {{ $direction }}</dt><dd>{{ implode(', ', $names) ?: '—' }}</dd></div>
                @endforeach
                <div class="col-span-full"><dt>Notes</dt><dd>{{ $sourcing->comparison_notes ?? '—' }}</dd></div>
            </dl>
        </x-card>
    @endif
</div>
@endsection
