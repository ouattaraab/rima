@extends('layouts.app')

@section('title', 'Écarts de prix et de calendrier')
@section('header', 'Sourcing véhicules')

@section('content')
<x-page-header
    title="Écarts de prix et de calendrier"
    :description="'Sourcings dont l\'écart de prix dépasse ±' . $threshold . ' % ou qui présentent un retard de calendrier.'"
    :back="route('f04.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f04.reports.variances.export', request()->query())">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<x-filters :action="route('f04.reports.variances')" :keys="['year']">
    <select name="year" aria-label="Exercice">
        <option value="">Exercice : tous</option>
        @foreach ($years as $y)
            <option value="{{ $y }}" @selected(request('year') == $y)>{{ $y }}</option>
        @endforeach
    </select>
</x-filters>

@if ($sourcings->isEmpty())
    <x-empty-state title="Aucun écart" description="Aucun sourcing ne dépasse les seuils." icon="checkmark-circle-02" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Ligne</th>
                <th>Exercice</th>
                <th>Modèle retenu</th>
                <th class="num">Budget (FCFA)</th>
                <th class="num">Retenu (FCFA)</th>
                <th class="num">Écart prix</th>
                <th class="num">Écart calendrier</th>
                <th>Statut</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sourcings as $s)
                <tr>
                    <td class="font-mono">{{ $s->programLine?->equipment_code ?? '—' }}</td>
                    <td>{{ $s->programLine?->program?->exercise_year ?? '—' }}</td>
                    <td class="font-mono">{{ $s->proposed_model_code }}</td>
                    <td class="num">{{ number_format((float) ($s->programLine?->unit_budget ?? 0), 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format((float) $s->retained_price, 0, ',', ' ') }}</td>
                    <td class="num">
                        @if (! is_null($s->budgetary_price_variance))
                            <span class="{{ abs((float) $s->budgetary_price_variance) > $threshold ? 'text-rose-700 font-semibold' : '' }}">{{ number_format((float) $s->budgetary_price_variance, 2, ',', ' ') }} %</span>
                        @else — @endif
                    </td>
                    <td class="num">
                        @if ($s->target_delivery_variance_days > 0)
                            <strong class="text-rose-700">+{{ $s->target_delivery_variance_days }} j</strong>
                        @else
                            {{ $s->target_delivery_variance_days ?? '—' }}
                        @endif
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
@endsection
