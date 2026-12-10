@extends('layouts.app')
@section('title', 'Immatriculations')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculations" description="Suivi des plaques provisoires et définitives, vérification DBCG.">
    <x-slot name="actions">
        <x-btn variant="ghost" icon="clock-01" :href="route('f08.reports.provisionals')">Échéances</x-btn>
        <x-btn variant="ghost" icon="chart-line-data-01" :href="route('f08.reports.definitives')">Définitives</x-btn>
        @can('registration.manage')
            <x-btn variant="secondary" icon="plus-sign" :href="route('f08.create.provisional')">Provisoire</x-btn>
            <x-btn icon="plus-sign" :href="route('f08.create.definitive')">Définitive</x-btn>
        @endcan
    </x-slot>
</x-page-header>

<x-stat-grid :cols="3" class="mb-4">
    <x-kpi label="Provisoires proches de l’expiration" :value="isset($expiring) ? $expiring->count() : $registrations->count()" tone="warning" :href="route('f08.index', ['filter' => 'provisionals_expiring'])" />
    <x-kpi label="Définitives à vérifier (DBCG)" :value="$pendingVerifications->count()" tone="info" :href="route('f08.index', ['filter' => 'pending_verification'])" />
    <x-kpi label="Immatriculations affichées" :value="method_exists($registrations, 'total') ? $registrations->total() : $registrations->count()" />
</x-stat-grid>

<nav class="flex flex-wrap items-center gap-2 mb-4" aria-label="Filtrer les immatriculations">
    @foreach([
        'all' => 'Toutes',
        'provisionals_active' => 'Provisoires actives',
        'provisionals_expiring' => 'Expirent bientôt',
        'pending_verification' => 'À vérifier (DBCG)',
        'definitives' => 'Définitives',
    ] as $value => $label)
        <x-btn size="sm" :variant="$filter === $value ? 'primary' : 'secondary'" :href="route('f08.index', ['filter' => $value])">{{ $label }}</x-btn>
    @endforeach
</nav>

@if($registrations->isEmpty())
    <x-empty-state title="Aucune immatriculation" :description="$filter === 'all' ? 'Ajoutez une immatriculation provisoire ou définitive.' : 'Aucune immatriculation ne correspond à ce filtre.'" icon="tag-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Numéro</th>
                <th>Type</th>
                <th>Véhicule (châssis)</th>
                <th>Émise le</th>
                <th>Validité</th>
                <th>Statut</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($registrations as $reg)
                <tr>
                    <td class="font-mono font-semibold whitespace-nowrap">{{ $reg->number }}</td>
                    <td>
                        @if($reg->type === 'provisional')
                            <x-badge tone="warning">Provisoire</x-badge>
                        @else
                            <x-badge tone="brand">Définitive</x-badge>
                        @endif
                    </td>
                    <td class="font-mono whitespace-nowrap">{{ $reg->vehicle?->chassis_number ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $reg->issue_date?->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap">
                        @if($reg->type === 'provisional' && $reg->validity_end)
                            jusqu’au {{ $reg->validity_end->format('d/m/Y') }}
                            @if($reg->validity_end->isPast())
                                <x-badge tone="danger" size="sm">Expirée</x-badge>
                            @elseif(abs($reg->validity_end->diffInDays(now())) <= 14)
                                <x-badge tone="warning" size="sm">Expire bientôt</x-badge>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if($reg->chassis_discrepancy_flag)
                            <x-badge tone="danger">Divergence châssis</x-badge>
                        @elseif($reg->type === 'definitive' && !$reg->verified_by_dbcg)
                            <x-badge tone="info">À vérifier</x-badge>
                        @elseif($reg->verified_by_dbcg)
                            <x-badge tone="success">Vérifiée</x-badge>
                        @else
                            —
                        @endif
                    </td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f08.show', $reg)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if(method_exists($registrations, 'links') && $registrations->hasPages())
            <x-slot name="footer">{{ $registrations->withQueryString()->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
