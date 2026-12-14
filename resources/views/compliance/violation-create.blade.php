@extends('layouts.app')

@section('title', 'Nouvelle amende')
@section('header', 'Nouvelle amende')

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Nouvelle amende" :back="route('compliance.violations')" />

    <form method="POST" action="{{ route('compliance.violations.store') }}" enctype="multipart/form-data" class="space-y-0">
        @csrf

        <x-form-section title="Vehicule & Conducteur" description="Véhicule concerné et conducteur éventuel.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="vehicle_id" label="Vehicule" required placeholder="— Selectionner un vehicule —">
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id)>
                            {{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }}
                        </option>
                    @endforeach
                </x-select>
                <x-select name="driver_id" label="Conducteur" placeholder="— Aucun —">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected(old('driver_id') == $u->id)>{{ $u->full_name }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-form-section>

        <x-form-section title="Details de l'infraction" description="Type, date et lieu de l'infraction.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="type" label="Type" required placeholder="— Type —">
                    @foreach(\App\Domain\Compliance\Models\Violation::TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(old('type') == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-input type="date" name="violation_date" label="Date de l'infraction" required :value="old('violation_date')" />
            </div>
            <x-input name="location" label="Lieu" placeholder="Lieu de l'infraction" :value="old('location')" />
        </x-form-section>

        <x-form-section title="Montants" description="Montant de l'amende et date limite.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="number" name="fine_amount" label="Montant de l'amende (F)" min="0" step="0.01" required placeholder="0" :value="old('fine_amount')" />
                <x-input type="date" name="due_date" label="Date limite de paiement" :value="old('due_date')" />
            </div>
        </x-form-section>

        <x-form-section title="Informations complementaires" description="Description libre et pièces jointes.">
            <x-textarea name="description" label="Description" rows="3" placeholder="Details de l'infraction..." :value="old('description')" />
            <x-form-field label="Photos" for="photos" help="Formats acceptes : JPG, PNG. Plusieurs fichiers possibles.">
                <input type="file" name="photos[]" id="photos" multiple accept="image/*" class="filter-input block w-full">
                @error('photos') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                @error('photos.*') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
            </x-form-field>
        </x-form-section>

        <div class="flex items-center gap-3 pt-6">
            <x-btn type="submit" variant="primary" icon="checkmark-circle-02">Enregistrer</x-btn>
            <x-btn variant="secondary" href="{{ route('compliance.violations') }}">Annuler</x-btn>
        </div>
    </form>
</div>
@endsection
