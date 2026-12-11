@extends('layouts.app')

@section('title', 'Nouveau sourcing')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Nouveau sourcing" description="Recherche d'offres pour une ligne planifiée du programme budgétaire." :back="route('f04.index')" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f04.store') }}" class="space-y-4">
        @csrf

        <x-card title="Ligne de programme">
            <div class="space-y-3">
                <x-select name="program_line_id" label="Ligne de programme" placeholder="— Sélectionner —" required
                          help="Seules les lignes planifiées sans sourcing déjà ouvert sont proposées.">
                    @foreach ($eligibleLines as $l)
                        <option value="{{ $l->id }}" @selected(old('program_line_id', $line?->id) === $l->id)>
                            {{ $l->equipment_code }} — {{ $l->nature }} — Budget : {{ number_format((float) $l->unit_budget, 0, ',', ' ') }} FCFA
                        </option>
                    @endforeach
                </x-select>
                <x-textarea name="comparison_notes" label="Notes de comparaison" rows="2" :value="old('comparison_notes')" />
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f04.index')">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Créer le sourcing</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
