@extends('layouts.app')

@section('title', 'Nouveau bon de maintenance')
@section('header', 'Nouveau bon de maintenance')

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Nouveau bon de maintenance" :back="route('maintenance.index')" />

    <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <x-form-section title="Vehicule" description="Vehicule concerne par l'intervention.">
            <x-select name="vehicle_id" label="Vehicule" required placeholder="— Selectionner un vehicule —">
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id)>
                        {{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }} ({{ $v->vehicle_type }})
                    </option>
                @endforeach
            </x-select>
        </x-form-section>

        <x-form-section title="Details de l'intervention" description="Type, categorie, priorite, description.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="type" label="Type" required placeholder="— Type —">
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(old('type') == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select name="category" label="Categorie" required placeholder="— Categorie —">
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::CATEGORIES as $val => $label)
                        <option value="{{ $val }}" @selected(old('category') == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="priority" label="Priorite" required placeholder="— Priorite —">
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::PRIORITIES as $val => $label)
                        <option value="{{ $val }}" @selected(old('priority') == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select name="garage_id" label="Garage" placeholder="Sans garage">
                    @foreach($garages as $garage)
                        <option value="{{ $garage->id }}" @selected(old('garage_id') == $garage->id)>{{ $garage->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <x-textarea name="description" label="Description" rows="3" required minlength="10" placeholder="Decrivez le probleme ou l'intervention prevue (min 10 caracteres)..." />
        </x-form-section>

        <x-form-section title="Planification" description="Dates d'entree, fin estimee et couts.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="date" name="entry_date" label="Date d'entree" required :value="old('entry_date', date('Y-m-d'))" />
                <x-input type="date" name="estimated_completion" label="Date de fin estimee" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="number" name="actual_cost" label="Cout estime (FCFA)" min="0" step="0.01" placeholder="0" />
                <x-input type="number" name="mileage_at_entry" label="Kilometrage a l'entree" min="0" placeholder="km au compteur" />
            </div>
        </x-form-section>

        <x-form-section title="Informations complementaires" description="Photos et notes libres.">
            <x-form-field label="Photos" for="photos">
                <input type="file" name="photos[]" id="photos" accept="image/*" multiple class="filter-input block w-full">
                @error('photos') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                @error('photos.*') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
            </x-form-field>
            <x-textarea name="notes" label="Notes" rows="3" placeholder="Observations..." />
        </x-form-section>

        <div class="flex items-center gap-3 pt-2">
            <x-btn type="submit" variant="primary">Enregistrer</x-btn>
            <x-btn href="{{ route('maintenance.index') }}" variant="secondary">Annuler</x-btn>
        </div>
    </form>
</div>
@endsection
