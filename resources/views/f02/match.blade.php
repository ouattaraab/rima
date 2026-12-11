@extends('layouts.app')

@section('title', 'Rapprochement ' . $line->equipment_code)
@section('header', 'Rapprochement')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Rapprocher ' . $line->equipment_code" description="Choisissez le véhicule à remplacer pour cette ligne du programme." :back="route('f02.index')" />

<div class="space-y-4">

    <x-card>
        <dl class="prima-dl">
            <div><dt>Nature</dt><dd>{{ $line->nature === 'Vehicule' ? 'Véhicule' : $line->nature }}</dd></div>
            <div><dt>Catégorie</dt><dd>{{ $line->category_code }}</dd></div>
            <div><dt>Structure</dt><dd>{{ $line->structure_code ?? '—' }}</dd></div>
            <div><dt>Budget unitaire</dt><dd>{{ number_format((float) $line->unit_budget, 0, ',', ' ') }} FCFA</dd></div>
        </dl>
    </x-card>

    @if ($errors->any())
        <x-alert type="danger" title="Rapprochement impossible">{{ $errors->first() }}</x-alert>
    @endif

    @if ($suggestions->isEmpty())
        <x-empty-state title="Aucune suggestion" description="Vérifiez que des véhicules de même catégorie sont disponibles." icon="search-01" />
    @else
        <form method="POST" action="{{ route('f02.match', $line) }}" class="space-y-4">
            @csrf

            <x-card :title="'Véhicules suggérés (' . $suggestions->count() . ')'" description="Classés par ancienneté et proximité de structure.">
                <div class="space-y-2">
                    @foreach ($suggestions as $vehicle)
                        <label class="flex items-center gap-3 rounded-md bg-white px-3 py-2 cursor-pointer hover:bg-slate-50 has-[:checked]:bg-[#ECFDF5]">
                            <input type="radio" name="vehicle_id" value="{{ $vehicle->id }}" required>
                            <div class="flex-1 min-w-0">
                                <div class="text-[13px] font-semibold text-slate-900">
                                    {{ $vehicle->registration_number ?? $vehicle->temporary_registration ?? '—' }}
                                    <span class="text-[12px] text-slate-500 ml-2 font-normal">{{ $vehicle->brand }} {{ $vehicle->model }} — {{ $vehicle->category }}</span>
                                </div>
                                <div class="text-[12px] text-slate-500">
                                    Mise en circulation : {{ optional($vehicle->commissioning_date)->format('d/m/Y') ?? '—' }}
                                    · Échéance : <strong class="text-slate-700">{{ optional($vehicle->theoretical_renewal_date)->format('d/m/Y') ?? '—' }}</strong>
                                    · Direction : {{ $vehicle->user_direction ?? '—' }}
                                    · {{ number_format($vehicle->mileage ?? 0, 0, ',', ' ') }} km
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </x-card>

            <div class="flex justify-end gap-2">
                <x-btn variant="outline" :href="route('f02.index')">Annuler</x-btn>
                <x-btn type="submit" icon="refresh">Rapprocher</x-btn>
            </div>
        </form>
    @endif
</div>
</div>
@endsection
