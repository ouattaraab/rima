@extends('layouts.app')

@section('title', 'Nouveau sourcing')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Nouveau sourcing" description="Démarrer la recherche d'offres pour une ligne planifiée du programme budgétaire." back="{{ route('f04.index') }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('f04.store') }}" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Ligne de programme</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Seules les lignes planifiées, sans sourcing déjà ouvert, sont éligibles (RG-F04-01).</p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <x-select name="program_line_id" label="Ligne de programme" placeholder="— Sélectionner —" required>
                    @foreach ($eligibleLines as $l)
                    <option value="{{ $l->id }}" @selected(old('program_line_id', $line?->id) === $l->id)>
                        {{ $l->equipment_code }} — {{ $l->nature }} — Budget : {{ number_format((float) $l->unit_budget, 0, ',', ' ') }} FCFA
                    </option>
                    @endforeach
                </x-select>

                <x-textarea name="comparison_notes" label="Notes de comparaison" rows="3" :value="old('comparison_notes')" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f04.index') }}">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Créer le sourcing</x-btn>
        </div>
    </form>
</div>
@endsection
