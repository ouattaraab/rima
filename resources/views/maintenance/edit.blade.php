@extends('layouts.app')

@section('title', 'Modifier intervention')
@section('header', 'Modifier intervention')

@section('content')
<div class="max-w-3xl">
    <x-page-header title="Modifier intervention" :back="route('maintenance.show', $order->id)" />

    <form method="POST" action="{{ route('maintenance.update', $order->id) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <x-form-section title="Vehicule" description="Vehicule concerne par l'intervention.">
            <x-select name="vehicle_id" label="Vehicule" required>
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected(old('vehicle_id', $order->vehicle_id) == $v->id)>
                        {{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }}
                    </option>
                @endforeach
            </x-select>
        </x-form-section>

        <x-form-section title="Details de l'intervention" description="Type, categorie, priorite et description.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="type" label="Type" required>
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(old('type', $order->type) == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select name="category" label="Categorie" required>
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::CATEGORIES as $val => $label)
                        <option value="{{ $val }}" @selected(old('category', $order->category) == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="priority" label="Priorite" required>
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::PRIORITIES as $val => $label)
                        <option value="{{ $val }}" @selected(old('priority', $order->priority) == $val)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select name="garage_id" label="Garage" placeholder="Sans garage">
                    @foreach($garages as $garage)
                        <option value="{{ $garage->id }}" @selected(old('garage_id', $order->garage_id) == $garage->id)>{{ $garage->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <x-textarea name="description" label="Description" rows="3" required minlength="10" :value="old('description', $order->description)" />
            <x-textarea name="diagnosis" label="Diagnostic" rows="3" placeholder="Resultat du diagnostic..." :value="old('diagnosis', $order->diagnosis)" />
        </x-form-section>

        <x-form-section title="Planification" description="Dates d'entree, de fin estimee et effective.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="date" name="entry_date" label="Date d'entree" required :value="old('entry_date', $order->entry_date?->format('Y-m-d'))" />
                <x-input type="date" name="estimated_completion" label="Date de fin estimee" :value="old('estimated_completion', $order->estimated_completion?->format('Y-m-d'))" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input type="date" name="actual_completion" label="Date de fin reelle" :value="old('actual_completion', $order->actual_completion?->format('Y-m-d'))" />
                <x-input type="number" name="mileage_at_entry" label="Kilometrage a l'entree" min="0" :value="old('mileage_at_entry', $order->mileage_at_entry)" />
            </div>
        </x-form-section>

        <x-form-section title="Couts" description="Repartition main d'oeuvre, pieces, total.">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input type="number" name="labor_cost" label="Cout main d'oeuvre (F)" min="0" step="0.01" placeholder="0" :value="old('labor_cost', $order->labor_cost)" />
                <x-input type="number" name="parts_cost" label="Cout pieces (F)" min="0" step="0.01" placeholder="0" :value="old('parts_cost', $order->parts_cost)" />
                <x-input type="number" name="actual_cost" label="Cout total (F)" min="0" step="0.01" placeholder="0" :value="old('actual_cost', $order->actual_cost)" />
            </div>
        </x-form-section>

        <x-form-section title="Informations complementaires" description="Photos et notes libres.">
            <x-form-field label="Photos" for="photos">
                @if($order->attachments && count($order->attachments) > 0)
                    <p class="text-[11px] text-slate-500 mb-1">{{ count($order->attachments) }} photo(s) existante(s)</p>
                @endif
                <input type="file" name="photos[]" id="photos" accept="image/*" multiple class="filter-input block w-full">
                @error('photos') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                @error('photos.*') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
            </x-form-field>
            <x-textarea name="notes" label="Notes" rows="3" :value="old('notes', $order->notes)" />
        </x-form-section>

        <div class="flex items-center gap-3 pt-2">
            <x-btn type="submit" variant="primary">Mettre a jour</x-btn>
            <x-btn href="{{ route('maintenance.show', $order->id) }}" variant="secondary">Annuler</x-btn>
        </div>
    </form>
</div>
@endsection
