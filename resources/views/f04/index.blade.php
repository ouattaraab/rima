@extends('layouts.app')

@section('title', 'Sourcing véhicules')
@section('header', 'Sourcing véhicules')

@section('content')
<x-page-header title="Sourcing véhicules" description="Choix du modèle et du concessionnaire avec offres comparatives.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart-01" href="{{ route('f04.reports.variances') }}">État des écarts</x-btn>
        @can('sourcing.manage')
            <x-btn icon="plus-sign" href="{{ route('f04.create') }}">Nouveau sourcing</x-btn>
        @endcan
    </x-slot>
</x-page-header>

<form method="GET" class="border-b border-slate-200 pb-4 mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <select name="status" class="filter-input flex-1 min-w-0" onchange="this.form.submit()">
            <option value="">Statut : Tous</option>
            <option value="draft" @selected(request('status')==='draft')>Brouillon</option>
            <option value="validated" @selected(request('status')==='validated')>Validé</option>
        </select>
        <x-btn type="submit" size="sm">Filtrer</x-btn>
        @if(request()->filled('status'))
            <a href="{{ route('f04.index') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Réinitialiser</a>
        @endif
    </div>
</form>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Ligne programme</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Modèle retenu</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Prix HT</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Écart budget</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($sourcings as $s)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">{{ $s->programLine->equipment_code ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $s->proposed_model_code }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $s->retained_price, 0, ',', ' ') }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] border-l border-slate-100">
                    @if (!is_null($s->budgetary_price_variance))
                        <span class="{{ abs((float) $s->budgetary_price_variance) > 10 ? 'text-rose-600 font-semibold' : 'text-slate-700' }}">
                            {{ number_format((float) $s->budgetary_price_variance, 2) }} %
                        </span>
                    @else <span class="text-slate-400">—</span> @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    @if($s->status === 'validated')
                        <x-badge tone="brand">Validé</x-badge>
                    @else
                        <x-badge tone="warning">Brouillon</x-badge>
                    @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                    <a href="{{ route('f04.show', $s) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Voir</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="p-0"><x-empty-state title="Aucun sourcing" description="Démarrez un sourcing depuis une ligne éligible ci-dessous." icon="search-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($sourcings->hasPages())
<div class="border-t border-slate-200 px-5 py-3">
    {{ $sourcings->links() }}
</div>
@endif

@if ($eligibleLines->isNotEmpty())
<div class="mt-10">
    <x-section-title title="Lignes éligibles au sourcing ({{ $eligibleLines->count() }})" />

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Code équipement</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Direction</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Modèle budget</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Budget unitaire</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($eligibleLines as $line)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">{{ $line->equipment_code }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->structure_code }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->budgeted_model_code ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $line->unit_budget, 0, ',', ' ') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        @can('sourcing.manage')
                        <a href="{{ route('f04.create', ['program_line_id' => $line->id]) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Démarrer sourcing</a>
                        @endcan
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
