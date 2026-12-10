@extends('layouts.app')

@section('title', 'Sourcing véhicules')
@section('header', 'Sourcing véhicules')

@section('content')
<x-page-header title="Sourcing véhicules" description="Choix du modèle et du concessionnaire à partir d'offres comparatives.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart-line-data-01" :href="route('f04.reports.variances')">État des écarts</x-btn>
        @can('sourcing.manage')
            <x-btn icon="plus-sign" :href="route('f04.create')">Nouveau sourcing</x-btn>
        @endcan
    </x-slot>
</x-page-header>

<x-filters :keys="['status']">
    <select name="status" aria-label="Statut">
        <option value="">Statut : tous</option>
        <option value="draft" @selected(request('status') === 'draft')>Brouillon</option>
        <option value="validated" @selected(request('status') === 'validated')>Validé</option>
    </select>
</x-filters>

@if ($sourcings->isEmpty())
    <x-empty-state title="Aucun sourcing"
        :description="request()->filled('status') ? 'Aucun sourcing ne correspond à ce statut.' : 'Démarrez un sourcing depuis une ligne éligible ci-dessous.'"
        icon="search-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Ligne programme</th>
                <th>Modèle retenu</th>
                <th class="num">Prix HT (FCFA)</th>
                <th class="num">Écart budget</th>
                <th>Statut</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sourcings as $s)
                <tr>
                    <td class="font-semibold">{{ $s->programLine->equipment_code ?? '—' }}</td>
                    <td>{{ $s->proposed_model_code ?? '—' }}</td>
                    <td class="num">{{ number_format((float) $s->retained_price, 0, ',', ' ') }}</td>
                    <td class="num">
                        @if (!is_null($s->budgetary_price_variance))
                            <span class="{{ abs((float) $s->budgetary_price_variance) > 10 ? 'text-rose-700 font-semibold' : '' }}">{{ number_format((float) $s->budgetary_price_variance, 2, ',', ' ') }} %</span>
                        @else — @endif
                    </td>
                    <td>
                        @if ($s->status === 'validated')
                            <x-badge tone="brand">Validé</x-badge>
                        @else
                            <x-badge tone="draft">Brouillon</x-badge>
                        @endif
                    </td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f04.show', $s)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if ($sourcings->hasPages())
            <x-slot name="footer">{{ $sourcings->links() }}</x-slot>
        @endif
    </x-table>
@endif

@if ($eligibleLines->isNotEmpty())
    <h3 class="font-heading text-[15px] font-bold text-slate-900 mt-6 mb-2">Lignes éligibles au sourcing ({{ $eligibleLines->count() }})</h3>
    <x-table>
        <thead>
            <tr>
                <th>Code équipement</th>
                <th>Direction</th>
                <th>Modèle budgété</th>
                <th class="num">Budget unitaire (FCFA)</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($eligibleLines as $line)
                <tr>
                    <td class="font-semibold">{{ $line->equipment_code }}</td>
                    <td>{{ $line->structure_code }}</td>
                    <td>{{ $line->budgeted_model_code ?? '—' }}</td>
                    <td class="num">{{ number_format((float) $line->unit_budget, 0, ',', ' ') }}</td>
                    <td class="actions">
                        @can('sourcing.manage')
                            <x-btn size="sm" variant="outline" icon="plus-sign" :href="route('f04.create', ['program_line_id' => $line->id])">Démarrer</x-btn>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
