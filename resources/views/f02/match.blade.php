@extends('layouts.app')

@section('title', 'Rapprochement ' . $line->equipment_code)
@section('header', 'Rapprochement')

@section('content')
<x-page-header title="Rapprocher {{ $line->equipment_code }}" description="Sélectionner le véhicule à remplacer pour cette ligne de programme." :back="route('f02.index')" />

<div class="mx-auto max-w-5xl space-y-6">

    <div class="p-5 grid grid-cols-2 md:grid-cols-4 gap-4 text-[13px]">
        <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Nature</p><p class="text-slate-900 font-medium mt-0.5">{{ $line->nature }}</p></div>
        <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Catégorie</p><p class="text-slate-900 font-medium mt-0.5">{{ $line->category_code }}</p></div>
        <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Structure</p><p class="text-slate-900 font-medium mt-0.5">{{ $line->structure_code ?? '—' }}</p></div>
        <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Budget unitaire</p><p class="text-slate-900 font-medium mt-0.5">{{ number_format((float) $line->unit_budget, 0, ',', ' ') }} FCFA</p></div>
    </div>

    @if($errors->any())
        <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <strong>Erreur :</strong> {{ $errors->first() }}
        </div>
    @endif

    <div class="border border-slate-200">
        <div class="px-5 py-3 border-b border-slate-200">
            <p class="text-[13px] font-semibold text-slate-900">Suggestions de véhicules à remplacer ({{ $suggestions->count() }})</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Classés par ancienneté + proximité structure.</p>
        </div>
        <form method="POST" action="{{ route('f02.match', $line) }}" class="divide-y divide-slate-100">
            @csrf

            @forelse($suggestions as $vehicle)
                <label class="px-5 py-3 flex items-center gap-3 hover:bg-slate-50/50 transition-colors cursor-pointer">
                    <input type="radio" name="vehicle_id" value="{{ $vehicle->id }}" required class="text-[#2DB56B] border-slate-300 focus:ring-[#2DB56B]">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-slate-900">
                            {{ $vehicle->registration_number ?? $vehicle->temporary_registration ?? '—' }}
                            <span class="text-[12px] text-slate-500 ml-2 font-normal">{{ $vehicle->brand }} {{ $vehicle->model }} — {{ $vehicle->category }}</span>
                        </div>
                        <div class="text-[12px] text-slate-500 mt-0.5">
                            Mise en circulation : {{ optional($vehicle->commissioning_date)->format('d/m/Y') ?? '—' }}
                            · Échéance : <strong class="text-slate-700">{{ optional($vehicle->theoretical_renewal_date)->format('d/m/Y') ?? '—' }}</strong>
                            · Direction : {{ $vehicle->user_direction ?? '—' }}
                            · Km : {{ number_format($vehicle->mileage ?? 0, 0, ',', ' ') }}
                        </div>
                    </div>
                </label>
            @empty
                <x-empty-state title="Aucune suggestion" description="Vérifiez que des véhicules de même catégorie sont disponibles." icon="search-01" />
            @endforelse

            @if($suggestions->isNotEmpty())
                <div class="px-5 py-3 bg-slate-50/30 flex items-center justify-end gap-3">
                    <x-btn variant="secondary" :href="route('f02.index')">Annuler</x-btn>
                    <x-btn type="submit" icon="refresh">Rapprocher</x-btn>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
