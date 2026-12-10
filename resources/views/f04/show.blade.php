@extends('layouts.app')

@section('title', 'Sourcing ' . ($sourcing->programLine->equipment_code ?? ''))
@section('header', 'Sourcing véhicules')

@section('content')
<x-page-header
    title="Sourcing : {{ $sourcing->programLine->equipment_code ?? '—' }}"
    description="Programme : {{ $sourcing->programLine->program_id ?? '—' }} — Budget : {{ number_format((float) ($sourcing->programLine->unit_budget ?? 0), 0, ',', ' ') }} FCFA"
    back="{{ route('f04.index') }}">
    @if ($sourcing->status === 'draft')
        <x-slot name="actions">
            @can('sourcing.manage')
                <x-btn variant="secondary" icon="plus-sign" href="{{ route('f04.offers.create', $sourcing) }}">Ajouter offre</x-btn>
            @endcan
            @can('sourcing.validate')
                <x-btn icon="checkmark-circle-02" href="{{ route('f04.validateForm', $sourcing) }}">Valider le sourcing</x-btn>
            @endcan
        </x-slot>
    @endif
</x-page-header>

<div class="mb-6 flex items-center gap-2">
    <span class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Statut :</span>
    @if($sourcing->status === 'validated')
        <x-badge tone="brand">Validé</x-badge>
    @else
        <x-badge tone="warning">Brouillon</x-badge>
    @endif
</div>

@if ($errors->any())
    <div class="mb-5 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
        @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    </div>
@endif

<x-stat-grid cols="3" class="mb-8">
    <x-kpi
        label="Offres saisies (min {{ $minOffers }})"
        :value="$sourcing->offers->count().' / '.$minOffers"
        :tone="$sourcing->offers->count() < $minOffers ? 'warning' : 'success'"
        :hint="$sourcing->offers->count() < $minOffers ? 'RG-F04-03 : minimum non atteint' : null"
        icon="search-01" />
    <x-kpi
        label="Prix retenu (HT)"
        :value="number_format((float) $sourcing->retained_price, 0, ',', ' ').' FCFA'"
        icon="money-03" />
    <x-kpi
        label="Écart vs budget"
        :value="is_null($sourcing->budgetary_price_variance) ? '—' : number_format((float) $sourcing->budgetary_price_variance, 2).' %'"
        :tone="abs((float) ($sourcing->budgetary_price_variance ?? 0)) > $varianceThreshold ? 'danger' : 'default'"
        :hint="abs((float) ($sourcing->budgetary_price_variance ?? 0)) > $varianceThreshold ? 'Seuil ±'.$varianceThreshold.' % dépassé (RG-F04-06)' : null"
        icon="percent-circle" />
</x-stat-grid>

<x-section-title title="Offres comparatives" />
<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Concessionnaire</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Modèle</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Prix HT</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Prix TTC</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Délai (sem.)</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Garantie</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">PJ</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Retenue</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($sourcing->offers as $o)
            <tr class="{{ $o->is_retained ? 'bg-[#ECFDF5]/40' : 'hover:bg-slate-50/50' }} transition-colors">
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700">{{ $o->options_json['dealer_name'] ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[12px] font-mono text-slate-700 border-l border-slate-100">{{ $o->model_code }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $o->price_ht, 0, ',', ' ') }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $o->price_ttc ? number_format((float) $o->price_ttc, 0, ',', ' ') : '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $o->delivery_lead_weeks ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $o->warranty_duration_months ? $o->warranty_duration_months.' m.' : '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[11px] text-slate-500 border-l border-slate-100">
                    @if ($o->offer_path) <span title="Offre" class="mr-1">O</span> @endif
                    @if ($o->pro_forma_path) <span title="Pro forma" class="mr-1">P</span> @endif
                    @if ($o->technical_sheet_path) <span title="Fiche technique">F</span> @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    @if ($o->is_retained)
                        <x-badge tone="brand">Retenue</x-badge>
                    @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                    @if ($sourcing->status === 'draft')
                        @can('sourcing.manage')
                            @if (!$o->is_retained)
                                <a href="{{ route('f04.offers.retainForm', [$sourcing, $o]) }}" class="text-[12px] text-[#2DB56B] hover:underline">Retenir</a>
                            @endif
                            <a href="{{ route('f04.offers.edit', [$sourcing, $o]) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline ml-2">Modifier</a>
                            @if (!$o->is_retained)
                            <form action="{{ route('f04.offers.destroy', [$sourcing, $o]) }}" method="POST" class="inline ml-2" onsubmit="return confirm('Supprimer cette offre ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[12px] text-rose-600 hover:underline">Suppr.</button>
                            </form>
                            @endif
                        @endcan
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="9" class="p-0"><x-empty-state title="Aucune offre saisie" description="Ajoutez au moins {{ $minOffers }} offres pour pouvoir valider ce sourcing." icon="search-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($sourcing->status === 'validated')
<div class="mt-6 mb-4 flex items-center gap-2">
    <x-btn variant="secondary" icon="document-01" href="{{ route('f04.reports.synthesis.download', $sourcing) }}">Télécharger la synthèse DLA-DCGFL-DBCG (.docx)</x-btn>
    <x-btn variant="secondary" icon="download-02" href="{{ route('f04.reports.comparison.export', $sourcing) }}">Export comparatif CSV</x-btn>
</div>
<div class="mt-2 p-6">
    <x-section-title title="Validation" />
    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-[13px]">
        <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Date session</dt>
             <dd class="text-slate-700">{{ $sourcing->validation_session_date?->format('d/m/Y') ?? '—' }}</dd></div>
        <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Validé par</dt>
             <dd class="text-slate-700">{{ $sourcing->validator?->name ?? '—' }} {{ $sourcing->validated_at ? '· '.$sourcing->validated_at->format('d/m/Y H:i') : '' }}</dd></div>
        <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Quantité validée (RG-F04-07)</dt>
             <dd class="text-slate-700">{{ $sourcing->validated_quantity ?? '—' }} / {{ $sourcing->programLine->quantity ?? '—' }}</dd></div>
        @php
            $participants = $sourcing->validation_participants ?? [];
            $byDir = ['DLA' => [], 'DCGFL' => [], 'DBCG' => []];
            foreach ($participants as $p) {
                if (is_array($p) && !empty($p['direction'])) {
                    $byDir[$p['direction']][] = $p['name'] ?? ($p['user_id'] ?? '—');
                } elseif (is_string($p)) {
                    $byDir['DLA'][] = $p; // ancien format libre — à vider progressivement
                }
            }
        @endphp
        <div class="md:col-span-2"><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Séance tripartite (RG-F04-05)</dt>
             <dd class="text-slate-700">
                 <div class="space-y-1">
                     @foreach ($byDir as $direction => $names)
                         <div><span class="text-[11px] font-semibold text-slate-500 uppercase mr-2">{{ $direction }}</span>{{ implode(', ', $names) ?: '—' }}</div>
                     @endforeach
                 </div>
             </dd></div>
        <div class="md:col-span-2"><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Notes</dt>
             <dd class="text-slate-700">{{ $sourcing->comparison_notes ?? '—' }}</dd></div>
    </dl>
</div>
@endif
@endsection
