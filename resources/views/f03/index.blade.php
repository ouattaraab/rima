@extends('layouts.app')

@section('title', 'Besoins hors budget')
@section('header', 'Besoins hors budget')

@php
    use App\Domain\Incorporation\Models\OutOfBudgetRequest;
    $filters = [
        'nature' => request('nature'),
        'motif' => request('motif'),
        'direction' => request('direction'),
    ];
    $directionsList = OutOfBudgetRequest::query()
        ->whereNotNull('requesting_direction')
        ->distinct()
        ->orderBy('requesting_direction')
        ->pluck('requesting_direction')
        ->all();
@endphp

@section('content')
<x-page-header title="Besoins hors budget" description="Renouvellements anticipés et extensions non budgétisées.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart-line-data-01" :href="route('f03.summary')">Cumul par direction</x-btn>
        <x-btn variant="secondary" icon="download-02" :href="route('f03.export', array_filter($filters + ['state' => $state]))">Export CSV</x-btn>
        @can('out_of_budget.manage')
            <x-btn icon="plus-sign" :href="route('f03.create')">Nouvelle demande</x-btn>
        @endcan
    </x-slot>
</x-page-header>

@php
    $etats = [
        'draft' => ['Brouillon', 'draft'],
        'submitted' => ['Soumise', 'info'],
        'complement_requested' => ['À compléter', 'warning'],
        'reported' => ['Reportée', 'warning'],
        'validated' => ['Validée', 'brand'],
        'rejected' => ['Rejetée', 'danger'],
    ];
@endphp

<x-filters :action="route('f03.index')" :keys="['state', 'nature', 'direction']" :moreKeys="['motif']">
    <select name="state" aria-label="État">
        <option value="">État : tous ({{ array_sum($counts) }})</option>
        @foreach ($etats as $cle => [$libelle])
            <option value="{{ $cle }}" @selected($state === $cle)>{{ $libelle }} ({{ $counts[$cle] ?? 0 }})</option>
        @endforeach
    </select>
    <select name="nature" aria-label="Nature">
        <option value="">Nature : toutes</option>
        @foreach (OutOfBudgetRequest::NATURES as $key => $label)
            <option value="{{ $key }}" @selected($filters['nature'] === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="direction" aria-label="Direction">
        <option value="">Direction : toutes</option>
        @foreach ($directionsList as $d)
            <option value="{{ $d }}" @selected($filters['direction'] === $d)>{{ $d }}</option>
        @endforeach
    </select>
    <x-slot name="more">
        <select name="motif" aria-label="Motif">
            <option value="">Motif : tous</option>
            @foreach (OutOfBudgetRequest::MOTIFS as $key => $label)
                <option value="{{ $key }}" @selected($filters['motif'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </x-slot>
</x-filters>

@if ($requests->isEmpty())
    <x-empty-state title="Aucune demande" description="Aucune demande hors budget à afficher." icon="flag-01"
        :actionLabel="auth()->user()->can('out_of_budget.manage') ? 'Nouvelle demande' : null"
        :actionHref="auth()->user()->can('out_of_budget.manage') ? route('f03.create') : null" />
@else
    <x-table>
        <thead>
            <tr>
                <th>N° demande</th>
                <th>Nature</th>
                <th>Motif</th>
                <th>Direction</th>
                <th class="num">Estimation (FCFA)</th>
                <th>État</th>
                <th>Créée le</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($requests as $r)
                @php [$libelle, $ton] = $etats[$r->state] ?? [ucfirst($r->state), 'neutral']; @endphp
                <tr>
                    <td class="font-semibold whitespace-nowrap">{{ $r->request_number }}</td>
                    <td>{{ OutOfBudgetRequest::NATURES[$r->need_type] ?? $r->need_type }}</td>
                    <td>{{ OutOfBudgetRequest::MOTIFS[$r->motif] ?? $r->motif }}</td>
                    <td>{{ $r->requesting_direction }}</td>
                    <td class="num whitespace-nowrap">{{ number_format((float) $r->unit_estimate * (int) $r->quantity, 0, ',', ' ') }}</td>
                    <td class="whitespace-nowrap"><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td class="whitespace-nowrap">{{ $r->created_at->format('d/m/Y') }}</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f03.show', $r)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if ($requests->hasPages())
            <x-slot name="footer">{{ $requests->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
