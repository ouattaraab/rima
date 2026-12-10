@extends('layouts.app')
@section('title', 'Réception conformité')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Réception conformité" description="Fiches de réception des véhicules et motos livrés par les fournisseurs.">
    <x-slot name="actions">
        <x-btn href="{{ route('f07.create') }}" icon="plus-sign">Nouvelle fiche</x-btn>
    </x-slot>
</x-page-header>

{{-- Filtres --}}
<form method="GET" action="{{ route('f07.index') }}" class="border-b border-slate-200 pb-4 mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <select name="status" class="filter-input flex-1 min-w-0" onchange="this.form.submit()">
            <option value="">Statut : Tous</option>
            <option value="draft" @selected($status === 'draft')>Brouillon</option>
            <option value="reserved" @selected($status === 'reserved')>Réserves ouvertes</option>
            <option value="validated" @selected($status === 'validated')>Validées</option>
        </select>
        <x-btn type="submit">Filtrer</x-btn>
        @if($status)
            <a href="{{ route('f07.index') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Réinitialiser</a>
        @endif
    </div>
</form>

<p class="text-[12px] text-slate-500 mb-2">Fiches de réception <span class="text-slate-900 font-medium">({{ $deliveries->total() }})</span></p>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Ligne programme</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Date</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">BL</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Châssis</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Réserves</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($deliveries as $d)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] font-mono text-slate-700">{{ optional($d->programLine)->id }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ optional($d->delivery_date)->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] font-mono text-slate-900 border-l border-slate-100">{{ $d->delivery_bl_number }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] font-mono text-slate-700 border-l border-slate-100">{{ optional($d->vehicle)->chassis_number ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($d->status === 'validated')
                            <x-badge tone="brand">Validée</x-badge>
                        @elseif($d->status === 'reserved')
                            <x-badge tone="warning">Réserves</x-badge>
                        @else
                            <x-badge tone="draft">Brouillon</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @php $openReserves = $d->reserves->where('status', 'open')->count(); @endphp
                        @if($openReserves > 0)
                            <x-badge tone="danger">{{ $openReserves }} ouverte(s)</x-badge>
                        @else
                            <span class="text-slate-400 text-[12px]">—</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        <a href="{{ route('f07.show', $d) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Voir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-0"><x-empty-state title="Aucune fiche de réception" description="Enregistrez votre première réception." icon="task-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($deliveries->hasPages())
<div class="border-t border-slate-200 px-5 py-3">
    {{ $deliveries->links() }}
</div>
@endif

@if($eligible->count() > 0)
<div class="mt-10">
    <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3">Lignes en préparation <span class="text-slate-500 normal-case tracking-normal">({{ $eligible->count() }} commandes passées, livraison à enregistrer)</span></p>

    <div class="overflow-x-auto border-t border-slate-200">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Catégorie</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Équipement</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Direction</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Date souhaitée</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($eligible as $line)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700">{{ $line->category_code }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-[12px] font-mono text-slate-700 border-l border-slate-100">{{ $line->equipment_code ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $line->user_direction ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ optional($line->desired_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                            <x-btn size="sm" href="{{ route('f07.create', ['program_line_id' => $line->id]) }}">Réceptionner</x-btn>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
