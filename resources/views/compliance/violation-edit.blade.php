@extends('layouts.app')

@section('title', 'Modifier amende - ' . $violation->reference)
@section('header', 'Modifier amende')

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Modifier amende" :back="route('compliance.violations.show', $violation->id)" />

    <form method="POST" action="{{ route('compliance.violations.update', $violation->id) }}" enctype="multipart/form-data" class="space-y-0">
        @csrf
        @method('PUT')

        <x-form-section title="Vehicule & Conducteur" description="Véhicule concerné et conducteur éventuel.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="vehicle_id" label="Vehicule" required placeholder="— Selectionner un vehicule —">
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id', $violation->vehicle_id) == $v->id)>
                            {{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }}
                        </option>
                    @endforeach
                </x-select>
                <x-select name="driver_id" label="Conducteur" placeholder="— Aucun —">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected(old('driver_id', $violation->driver_id) == $u->id)>{{ $u->full_name }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-form-section>

        <x-form-section title="Details de l'infraction" description="Type, date et lieu de l'infraction.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="type" label="Type" required placeholder="— Type —">
                    @foreach(\App\Domain\Compliance\Models\Violation::TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(old('type', $violation->type) == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-input type="date" name="violation_date" label="Date de l'infraction" required :value="old('violation_date', $violation->violation_date?->format('Y-m-d'))" />
            </div>
            <x-input name="location" label="Lieu" placeholder="Lieu de l'infraction" :value="old('location', $violation->location)" />
        </x-form-section>

        <x-form-section title="Montants" description="Montant de l'amende et date limite.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="number" name="fine_amount" label="Montant de l'amende (F)" min="0" step="0.01" required :value="old('fine_amount', $violation->fine_amount)" />
                <x-input type="date" name="due_date" label="Date limite de paiement" :value="old('due_date', $violation->due_date?->format('Y-m-d'))" />
            </div>
        </x-form-section>

        <x-form-section title="Paiement" description="Suivi du règlement de l'amende.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="number" name="paid_amount" label="Montant paye (F)" min="0" step="0.01" :value="old('paid_amount', $violation->paid_amount)" />
                <x-select name="payment_status" label="Statut paiement">
                    @foreach(\App\Domain\Compliance\Models\Violation::PAYMENT_STATUSES as $val => $label)
                        <option value="{{ $val }}" @selected(old('payment_status', $violation->payment_status) == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-input type="date" name="payment_date" label="Date de paiement" :value="old('payment_date', $violation->payment_date?->format('Y-m-d'))" />
                <x-input name="payment_reference" label="Reference de paiement" placeholder="Numero de recu..." :value="old('payment_reference', $violation->payment_reference)" />
            </div>
        </x-form-section>

        <x-form-section title="Informations complementaires" description="Description libre et pièces jointes.">
            <x-textarea name="description" label="Description" rows="3" placeholder="Details de l'infraction..." :value="old('description', $violation->description)" />

            @if($violation->photos && count($violation->photos) > 0)
            <x-form-field label="Photos existantes">
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                    @foreach($violation->photos as $photo)
                        <img src="{{ Storage::url($photo) }}" alt="Photo" class="w-full h-24 object-cover">
                    @endforeach
                </div>
            </x-form-field>
            @endif

            <x-form-field label="Ajouter des photos" for="photos" help="Formats acceptes : JPG, PNG. Plusieurs fichiers possibles.">
                <input type="file" name="photos[]" id="photos" multiple accept="image/*" class="filter-input block w-full">
                @error('photos') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                @error('photos.*') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
            </x-form-field>
        </x-form-section>

        <div class="flex items-center gap-3 pt-6">
            <x-btn type="submit" variant="primary" icon="checkmark-circle-02">Enregistrer</x-btn>
            <x-btn variant="secondary" href="{{ route('compliance.violations.show', $violation->id) }}">Annuler</x-btn>
        </div>
    </form>
</div>
@endsection
