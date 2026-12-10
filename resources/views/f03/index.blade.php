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
<x-page-header title="Besoins hors budget" description="Renouvellements anticipés et extensions non budgétisées (RG-F03-02).">
    <x-slot name="actions">
        <x-btn variant="secondary" size="sm" icon="chart-bar" :href="route('f03.summary')">Cumul par direction</x-btn>
        <x-btn variant="secondary" size="sm" icon="download" :href="route('f03.export', array_filter($filters + ['state' => $state]))">Export CSV</x-btn>
        @can('out_of_budget.manage')
            <x-btn icon="plus-sign" :href="route('f03.create')">Nouvelle demande</x-btn>
        @endcan
    </x-slot>
</x-page-header>

@php
    $labels = [
        null => 'Toutes',
        'draft' => 'Brouillons',
        'submitted' => 'Soumises',
        'complement_requested' => 'À compléter',
        'reported' => 'Reportées',
        'validated' => 'Validées',
        'rejected' => 'Rejetées',
    ];
@endphp

<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-0 border-t border-b border-slate-200 mb-6">
    @foreach ($labels as $key => $label)
        <a href="{{ route('f03.index', array_filter(array_merge($filters, ['state' => $key]))) }}"
           class="p-4 border-l border-dashed border-slate-200 first:border-l-0 transition-colors
                  {{ $state === $key ? 'bg-[#ECFDF5]/40' : 'hover:bg-slate-50/50' }}">
            <p class="text-3xl font-bold {{ $state === $key ? 'text-[#2DB56B]' : 'text-slate-900' }}">{{ $key ? ($counts[$key] ?? 0) : array_sum($counts) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">{{ $label }}</p>
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('f03.index') }}" class="flex flex-wrap items-end gap-3 mb-6">
    @if ($state)
        <input type="hidden" name="state" value="{{ $state }}">
    @endif
    <div>
        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Nature</label>
        <select name="nature" class="filter-input text-[13px]">
            <option value="">— Toutes —</option>
            @foreach (OutOfBudgetRequest::NATURES as $key => $label)
                <option value="{{ $key }}" @selected($filters['nature'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Motif</label>
        <select name="motif" class="filter-input text-[13px]">
            <option value="">— Tous —</option>
            @foreach (OutOfBudgetRequest::MOTIFS as $key => $label)
                <option value="{{ $key }}" @selected($filters['motif'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Direction</label>
        <select name="direction" class="filter-input text-[13px]">
            <option value="">— Toutes —</option>
            @foreach ($directionsList as $d)
                <option value="{{ $d }}" @selected($filters['direction'] === $d)>{{ $d }}</option>
            @endforeach
        </select>
    </div>
    <x-btn type="submit" variant="secondary" size="sm" icon="filter">Filtrer</x-btn>
    @if (array_filter($filters))
        <x-btn variant="secondary" size="sm" :href="route('f03.index', $state ? ['state' => $state] : [])">Réinitialiser</x-btn>
    @endif
</form>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">N° demande</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Nature</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Motif</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Direction</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Estimation (FCFA)</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">État</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Créée le</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($requests as $r)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">{{ $r->request_number }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ OutOfBudgetRequest::NATURES[$r->need_type] ?? $r->need_type }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ OutOfBudgetRequest::MOTIFS[$r->motif] ?? $r->motif }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $r->requesting_direction }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $r->unit_estimate * (int) $r->quantity, 0, ',', ' ') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @php
                            $tones = [
                                'draft' => 'draft',
                                'submitted' => 'info',
                                'complement_requested' => 'warning',
                                'reported' => 'warning',
                                'validated' => 'brand',
                                'rejected' => 'danger',
                            ];
                        @endphp
                        <x-badge :tone="$tones[$r->state] ?? 'neutral'">{{ $labels[$r->state] ?? $r->state }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] text-slate-500 border-l border-slate-100">{{ $r->created_at->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        <a href="{{ route('f03.show', $r) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Voir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-0"><x-empty-state title="Aucune demande" description="Créez une nouvelle demande hors budget." icon="flag-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($requests->hasPages())
<div class="border-t border-slate-200 px-5 py-3">{{ $requests->links() }}</div>
@endif
@endsection
