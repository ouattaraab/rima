@extends('layouts.app')
@section('title', 'Immatriculations')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculations" description="Suivi des plaques provisoires et définitives, vérification DBCG.">
    <x-slot name="actions">
        @can('registration.manage')
            <x-btn variant="secondary" icon="plus-sign" href="{{ route('f08.create.provisional') }}">Provisoire</x-btn>
            <x-btn icon="plus-sign" href="{{ route('f08.create.definitive') }}">Définitive</x-btn>
        @endcan
    </x-slot>
</x-page-header>

{{-- KPI --}}
<x-stat-grid cols="3" class="mb-8">
    <x-kpi label="Provisoires à surveiller (expiration proche)" :value="isset($expiring) ? $expiring->count() : 0" tone="warning" />
    <x-kpi label="Définitives en attente vérification DBCG" :value="$pendingVerifications->count()" tone="info" />
    <x-kpi label="Total immatriculations (vue courante)" :value="is_object($registrations) && method_exists($registrations, 'total') ? $registrations->total() : $registrations->count()" />
</x-stat-grid>

{{-- Filtres chips --}}
<div class="border-b border-slate-200 pb-4 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        @foreach([
            'all' => 'Tout',
            'provisionals_active' => 'Provisoires actives',
            'provisionals_expiring' => 'Expirent bientôt',
            'pending_verification' => 'À vérifier (DBCG)',
            'definitives' => 'Définitives',
        ] as $value => $label)
            <a href="{{ route('f08.index', ['filter' => $value]) }}"
               class="inline-flex items-center text-[12px] font-medium px-3 py-1.5 rounded-full border transition-colors
                      {{ $filter === $value ? 'bg-[#2DB56B] text-white border-[#2DB56B] hover:bg-[#2AAE64]' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Numéro</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Type</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Véhicule (châssis)</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Émis le</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Validité</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($registrations as $reg)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] font-mono text-slate-900">{{ $reg->number }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($reg->type === 'provisional')
                            <x-badge tone="warning">Provisoire</x-badge>
                        @else
                            <x-badge tone="brand">Définitive</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] font-mono text-slate-700 border-l border-slate-100">{{ $reg->vehicle?->chassis_number ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $reg->issue_date?->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">
                        @if($reg->type === 'provisional' && $reg->validity_end)
                            jusqu'au {{ $reg->validity_end->format('d/m/Y') }}
                            @if($reg->validity_end->isPast())
                                <span class="block text-[11px] text-rose-600 font-semibold">EXPIRÉE</span>
                            @elseif($reg->validity_end->diffInDays(now()) <= 14)
                                <span class="block text-[11px] text-amber-600 font-semibold">expire bientôt</span>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($reg->chassis_discrepancy_flag)
                            <x-badge tone="danger">Divergence châssis</x-badge>
                        @elseif($reg->type === 'definitive' && !$reg->verified_by_dbcg)
                            <x-badge tone="info">À vérifier</x-badge>
                        @elseif($reg->verified_by_dbcg)
                            <x-badge tone="brand">Vérifiée</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        <a href="{{ route('f08.show', $reg) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Voir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-0"><x-empty-state title="Aucune immatriculation" description="Ajoutez une immatriculation provisoire ou définitive." icon="tag-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if(is_object($registrations) && method_exists($registrations, 'links') && $registrations->hasPages())
    <div class="border-t border-slate-200 px-5 py-3">
        {{ $registrations->links() }}
    </div>
@endif
@endsection
