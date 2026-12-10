@extends('layouts.app')

@section('title', 'Modifier plein')
@section('header', 'Modifier enregistrement')

@section('content')
<div class="max-w-3xl" x-data="{
    source: '{{ old('source', $record->source) }}',
    quantity: {{ old('quantity_liters', $record->quantity_liters) }},
    unitPrice: {{ old('unit_price', $record->unit_price) }},
    get totalCost() { return Math.round(this.quantity * this.unitPrice); }
}">
    <x-page-header title="Modifier enregistrement" :back="route('fuel.show', $record->id)" />

    @if($record->isRejected())
    <div class="bg-amber-50 border border-amber-200 p-4 mb-5">
        <p class="text-[13px] text-amber-800"><strong>Rejet :</strong> {{ $record->rejection_reason }}</p>
        @if($record->rejection_comment)
            <p class="text-[12px] text-amber-700 mt-1">{{ $record->rejection_comment }}</p>
        @endif
        <p class="text-[11px] text-amber-600 mt-1">Corrigez les informations et re-soumettez.</p>
    </div>
    @endif

    <form method="POST" action="{{ route('fuel.update', $record->id) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <x-form-section title="Vehicule" description="Vehicule concerne par le plein.">
            <x-select name="vehicle_id" label="Vehicule" required>
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected(old('vehicle_id', $record->vehicle_id) == $v->id)>
                        {{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }}
                    </option>
                @endforeach
            </x-select>
        </x-form-section>

        <x-form-section title="Details du plein" description="Date, type, source d'approvisionnement.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="date" name="fill_date" label="Date du plein" required :value="old('fill_date', $record->fill_date->format('Y-m-d'))" />
                <x-select name="fuel_type_id" label="Type de carburant" required>
                    @foreach($fuelTypes as $ft)
                        <option value="{{ $ft->id }}" @selected(old('fuel_type_id', $record->fuel_type_id) == $ft->id)>{{ $ft->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <x-select name="source" label="Source" required x-model="source">
                @foreach(\App\Domain\Fuel\Models\FuelRecord::SOURCES as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </x-select>

            <div x-show="source === 'carte_carburant'" x-cloak>
                <x-input name="card_number" label="Numero de carte" :value="old('card_number', $record->card_number)" />
            </div>
            <div x-show="source === 'bon_carburant'" x-cloak>
                <x-input name="bon_number" label="Numero de bon" :value="old('bon_number', $record->bon_number)" />
            </div>
            <div x-show="source === 'station_interne' || source === 'station_externe'" x-cloak>
                <x-input name="station_name" label="Nom de la station" :value="old('station_name', $record->station_name)" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input type="number" name="quantity_liters" label="Quantite (litres)" required step="0.01" min="0.01" x-model.number="quantity" />
                <x-input type="number" name="unit_price" label="Prix unitaire (FCFA)" required step="0.01" min="0.01" x-model.number="unitPrice" />
                <x-input type="number" name="total_cost" label="Montant total (FCFA)" required step="0.01" min="0.01" x-bind:value="totalCost" class="bg-slate-50" />
            </div>

            <x-input type="number" name="mileage_at_fill" label="Kilometrage au compteur" min="0" :value="old('mileage_at_fill', $record->mileage_at_fill)" />
        </x-form-section>

        <x-form-section title="Informations complementaires" description="Photo du recu et notes.">
            <x-form-field label="Photo du recu" for="receipt_photo">
                @if($record->receipt_photo)
                    <p class="text-[11px] text-slate-500 mb-1">Photo actuelle : {{ basename($record->receipt_photo) }}</p>
                @endif
                <input type="file" name="receipt_photo" id="receipt_photo" accept="image/*" class="filter-input block w-full">
            </x-form-field>
            <x-textarea name="notes" label="Notes" rows="3" :value="old('notes', $record->notes)" />
        </x-form-section>

        <div class="flex items-center gap-3 pt-2">
            <x-btn type="submit" variant="primary">Mettre a jour</x-btn>
            <x-btn href="{{ route('fuel.show', $record->id) }}" variant="secondary">Annuler</x-btn>
        </div>
    </form>
</div>
@endsection
