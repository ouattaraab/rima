@extends('layouts.app')

@section('title', 'Nouveau plein')
@section('header', 'Nouveau plein')

@section('content')
<div class="max-w-3xl" x-data="{
    source: '{{ old('source', 'station_externe') }}',
    quantity: {{ old('quantity_liters', 0) }},
    unitPrice: {{ old('unit_price', 0) }},
    get totalCost() { return Math.round(this.quantity * this.unitPrice); }
}">
    <x-page-header title="Nouveau plein" :back="route('fuel.index')" />

    <form method="POST" action="{{ route('fuel.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <x-form-section title="Vehicule" description="Vehicule concerne par le plein.">
            <x-select name="vehicle_id" label="Vehicule" required placeholder="— Selectionner un vehicule —">
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id)>
                        {{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }} ({{ $v->vehicle_type }})
                    </option>
                @endforeach
            </x-select>
        </x-form-section>

        <x-form-section title="Details du plein" description="Date, type, source d'approvisionnement.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="date" name="fill_date" label="Date du plein" :value="old('fill_date', date('Y-m-d'))" required />
                <x-select name="fuel_type_id" label="Type de carburant" required placeholder="— Type —">
                    @foreach($fuelTypes as $ft)
                        <option value="{{ $ft->id }}" @selected(old('fuel_type_id') == $ft->id)>{{ $ft->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <x-select name="source" label="Source d'approvisionnement" required x-model="source">
                @foreach(\App\Domain\Fuel\Models\FuelRecord::SOURCES as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </x-select>

            <div x-show="source === 'carte_carburant'" x-cloak>
                <x-input name="card_number" label="Numero de carte" placeholder="Ex: 4532-XXXX-XXXX" />
            </div>

            <div x-show="source === 'bon_carburant'" x-cloak>
                <x-input name="bon_number" label="Numero de bon" placeholder="Ex: BON-2026-0001" />
            </div>

            <div x-show="source === 'station_interne' || source === 'station_externe'" x-cloak>
                <x-input name="station_name" label="Nom de la station" placeholder="Ex: Total Cocody" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input type="number" name="quantity_liters" label="Quantite (litres)" required step="0.01" min="0.01" x-model.number="quantity" placeholder="0.00" />
                <x-input type="number" name="unit_price" label="Prix unitaire (FCFA)" required step="0.01" min="0.01" x-model.number="unitPrice" placeholder="0.00" />
                <x-input type="number" name="total_cost" label="Montant total (FCFA)" required step="0.01" min="0.01" x-bind:value="totalCost" placeholder="Auto-calcule" class="bg-slate-50" />
            </div>

            <x-input type="number" name="mileage_at_fill" label="Kilometrage au compteur" min="0" placeholder="km au moment du plein" />
        </x-form-section>

        <x-form-section title="Informations complementaires" description="Piece justificative et observations.">
            <x-form-field label="Photo du recu" for="receipt_photo">
                <input type="file" name="receipt_photo" id="receipt_photo" accept="image/*" class="filter-input block w-full">
                @error('receipt_photo') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
            </x-form-field>

            <x-textarea name="notes" label="Notes" rows="3" placeholder="Observations..." />
        </x-form-section>

        <div class="flex items-center gap-3 pt-2">
            <x-btn type="submit" variant="primary">Enregistrer</x-btn>
            <x-btn href="{{ route('fuel.index') }}" variant="secondary">Annuler</x-btn>
        </div>
    </form>
</div>
@endsection
