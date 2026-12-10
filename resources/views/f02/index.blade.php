@extends('layouts.app')

@section('title', 'Renouvellements')
@section('header', 'Renouvellements')

@section('content')
<x-page-header title="Renouvellement du parc" description="Identification des véhicules à renouveler + rapprochement avec le programme budgétaire (horizon : {{ $horizonMonths }} mois ; durée théorique par défaut : {{ $theoreticalUsageMonths }} mois — PRM-02 paramétrable par direction × type de contrat).">
    <x-slot name="actions">
        <x-btn variant="secondary" size="sm" :href="route('f02.early.index')" icon="alert-02">Renouvellements avant échéance</x-btn>
        <form method="GET" class="flex items-center gap-2">
            <label class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Horizon (mois)</label>
            <input type="number" name="horizon" value="{{ $horizonMonths }}" min="1" max="24" class="filter-input w-20">
            <x-btn type="submit" size="sm">Appliquer</x-btn>
        </form>
    </x-slot>
</x-page-header>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Véhicules à renouveler --}}
    <div class="border border-slate-200">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <p class="text-[13px] font-semibold text-slate-900">Véhicules à renouveler ({{ $vehiclesDue->total() }})</p>
            <span class="text-[11px] text-slate-500">Trié par échéance croissante</span>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($vehiclesDue as $vehicle)
                <div class="px-5 py-3 flex items-center justify-between hover:bg-slate-50/50 transition-colors">
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium text-slate-900">
                            {{ $vehicle->registration_number ?? $vehicle->temporary_registration ?? '—' }}
                            <span class="text-[12px] text-slate-500 ml-2 font-normal">{{ $vehicle->brand }} {{ $vehicle->model }}</span>
                        </div>
                        <div class="text-[12px] text-slate-500 mt-0.5">
                            Échéance : <strong class="text-slate-700">{{ optional($vehicle->theoretical_renewal_date)->format('d/m/Y') ?? '—' }}</strong>
                            · Direction : {{ $vehicle->user_direction ?? '—' }}
                            · Km : {{ number_format($vehicle->mileage ?? 0, 0, ',', ' ') }}
                        </div>
                    </div>
                    <x-btn variant="secondary" size="sm" :href="route('f02.early.form', $vehicle)" icon="alert-02">Demande anticipée</x-btn>
                </div>
            @empty
                <x-empty-state title="Aucun véhicule à renouveler dans l'horizon" icon="refresh" />
            @endforelse
        </div>
        @if($vehiclesDue->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">{{ $vehiclesDue->links() }}</div>
        @endif
    </div>

    {{-- Lignes à rapprocher --}}
    <div class="border border-slate-200">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <p class="text-[13px] font-semibold text-slate-900">Lignes à rapprocher ({{ $linesAwaiting->total() }})</p>
            <span class="text-[11px] text-slate-500">Programme budgétaire</span>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($linesAwaiting as $line)
                <div class="px-5 py-3 flex items-center justify-between hover:bg-slate-50/50 transition-colors">
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium text-slate-900">
                            {{ $line->equipment_code }}
                            <span class="text-[12px] text-slate-500 ml-2 font-normal">{{ $line->nature }} / {{ $line->category_code }}</span>
                        </div>
                        <div class="text-[12px] text-slate-500 mt-0.5">
                            Programme {{ optional($line->program)->exercise_year ?? '—' }}
                            · Trim. {{ $line->quarter ?? '—' }}
                            · Livraison souhaitée : {{ optional($line->desired_delivery_date)->format('d/m/Y') ?? '—' }}
                            · Direction : {{ $line->structure_code ?? '—' }}
                        </div>
                    </div>
                    <x-btn size="sm" :href="route('f02.match.form', $line)">Rapprocher</x-btn>
                </div>
            @empty
                <x-empty-state title="Aucune ligne en attente de rapprochement" icon="check-list" />
            @endforelse
        </div>
        @if($linesAwaiting->hasPages())
            <div class="px-5 py-3 border-t border-slate-200">{{ $linesAwaiting->links() }}</div>
        @endif
    </div>

</div>
@endsection
