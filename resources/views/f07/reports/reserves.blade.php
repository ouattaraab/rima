@extends('layouts.app')
@section('title', 'Suivi des réserves')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Suivi des réserves" description="Réserves ouvertes et levées sur les réceptions." :back="route('f07.index')" />

<x-stat-grid :cols="2" class="mb-4">
    <x-kpi label="Réserves ouvertes" :value="$counts['open']" tone="danger" icon="flag-01" :href="route('f07.reports.reserves', ['status' => 'open'])" />
    <x-kpi label="Réserves levées" :value="$counts['lifted']" tone="success" icon="checkmark-circle-02" :href="route('f07.reports.reserves', ['status' => 'lifted'])" />
</x-stat-grid>

<x-filters :keys="['status']">
    <select name="status" class="filter-input" aria-label="Statut">
        <option value="open" @selected($status === 'open')>Statut : ouvertes</option>
        <option value="lifted" @selected($status === 'lifted')>Statut : levées</option>
        <option value="all" @selected($status === 'all')>Statut : toutes</option>
    </select>
</x-filters>

@if($reserves->isEmpty())
    <x-empty-state title="Aucune réserve" description="Aucune réserve ne correspond à ce statut." icon="flag-01" />
@else
    @php $severites = ['blocker' => ['Bloquante', 'danger'], 'major' => ['Majeure', 'warning'], 'minor' => ['Mineure', 'info']]; @endphp
    <x-table>
        <thead>
            <tr>
                <th>Créée le</th><th>Châssis</th><th>Sévérité</th><th>Description</th><th>Statut</th><th>Levée le</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reserves as $r)
                @php [$libelle, $ton] = $severites[$r->severity] ?? [ucfirst($r->severity), 'neutral']; @endphp
                <tr>
                    <td class="whitespace-nowrap">{{ $r->created_at->format('d/m/Y') }}</td>
                    <td class="font-mono whitespace-nowrap">{{ $r->delivery?->chassis_number ?? '—' }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>{{ \Illuminate\Support\Str::limit($r->description, 120) }}</td>
                    <td>
                        @if($r->status === 'open')
                            <x-badge tone="warning">Ouverte</x-badge>
                        @else
                            <x-badge tone="success">Levée</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ $r->lifted_at ? \Carbon\Carbon::parse($r->lifted_at)->format('d/m/Y') : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        @if($reserves->hasPages())
            <x-slot name="footer">{{ $reserves->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
