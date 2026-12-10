@extends('layouts.app')
@section('title', 'Modifier la fiche de réception')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Modifier la fiche de réception" description="BL n° {{ $delivery->delivery_bl_number }}" :back="route('f07.show', $delivery)" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

@php $photos = (array) ($delivery->photos ?? []); @endphp

<div class="mx-auto max-w-5xl">
<form method="POST" action="{{ route('f07.update', $delivery) }}" class="space-y-0">
    @csrf
    @method('PUT')

    <x-form-section title="1. Livraison" description="BL, lieu, date (RG-F07-03).">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input type="date" name="availability_notified_date" label="Date mise à disposition" :value="old('availability_notified_date', optional($delivery->availability_notified_date)->toDateString())" />
            <x-input type="date" name="delivery_date" label="Date livraison *" required :value="old('delivery_date', optional($delivery->delivery_date)->toDateString())" />
            <x-input name="delivery_place" label="Lieu de livraison" :value="old('delivery_place', $delivery->delivery_place)" />
            <x-input name="delivery_bl_number" label="N° BL *" required :value="old('delivery_bl_number', $delivery->delivery_bl_number)" class="font-mono" />
        </div>
    </x-form-section>

    <x-form-section title="2. Identification" description="CT-F07-01 : VIN unique.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="chassis_number" label="N° châssis (VIN)" :value="old('chassis_number', $delivery->chassis_number)" class="font-mono" />
            <x-checkbox name="chassis_readable" label="VIN lisible" :checked="old('chassis_readable', $delivery->chassis_readable)" />
            <x-input name="engine_number" label="N° moteur" :value="old('engine_number', $delivery->engine_number)" class="font-mono" />
            <x-input name="vehicle_version" label="Version / finition" :value="old('vehicle_version', $delivery->vehicle_version)" />
            <x-input type="number" name="manufacturing_year" label="Année" :value="old('manufacturing_year', $delivery->manufacturing_year)" />
            <x-input name="color_received" label="Couleur" :value="old('color_received', $delivery->color_received)" />
        </div>
    </x-form-section>

    <x-form-section title="3. Caractéristiques techniques">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-select name="energy_type" label="Énergie" placeholder="—">
                @foreach(['Essence','Gasoil','Hybride','Electrique'] as $e)
                    <option value="{{ $e }}" @selected(old('energy_type', $delivery->energy_type) === $e)>{{ $e }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="engine_displacement_cm3" label="Cylindrée" :value="old('engine_displacement_cm3', $delivery->engine_displacement_cm3)" />
            <x-input type="number" name="fiscal_power" label="Puissance fiscale" :value="old('fiscal_power', $delivery->fiscal_power)" />
            <x-select name="transmission_type" label="Boîte" placeholder="—">
                @foreach(['Manuelle','Automatique','Semi-automatique'] as $t)
                    <option value="{{ $t }}" @selected(old('transmission_type', $delivery->transmission_type) === $t)>{{ $t }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="seats_count" label="Places" :value="old('seats_count', $delivery->seats_count)" />
            <x-input type="number" name="ptac_kg" label="PTAC (kg)" :value="old('ptac_kg', $delivery->ptac_kg)" />
            <x-input type="number" name="payload_kg" label="Charge utile (kg)" :value="old('payload_kg', $delivery->payload_kg)" />
            <x-input type="number" name="delivery_mileage" label="Km" :value="old('delivery_mileage', $delivery->delivery_mileage)" />
            <x-input type="date" name="vehicle_registration_date" label="1re immatriculation" :value="old('vehicle_registration_date', optional($delivery->vehicle_registration_date)->toDateString())" />
        </div>
    </x-form-section>

    <x-form-section title="4. Documents administratifs (CT-F07-02)" description="Tous ces documents doivent être remplis pour pouvoir valider la réception.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="bl_path" label="Bon de livraison (PDF)" :value="old('bl_path', $delivery->bl_path)" />
            <x-input name="conformity_certificate_path" label="Certificat de conformité" :value="old('conformity_certificate_path', $delivery->conformity_certificate_path)" />
            <x-input name="provisional_reg_doc_path" label="Immatriculation provisoire" :value="old('provisional_reg_doc_path', $delivery->provisional_reg_doc_path)" />
            <x-input name="grey_card_path" label="Carte grise provisoire" :value="old('grey_card_path', $delivery->grey_card_path)" />
            <x-input name="warranty_book_path" label="Carnet de garantie" :value="old('warranty_book_path', $delivery->warranty_book_path)" />
            <x-input name="vignette_path" label="Vignette" :value="old('vignette_path', $delivery->vignette_path)" />
        </div>
    </x-form-section>

    <x-form-section title="5. Photos F09 (CT-F07-03)" description="6 vues minimum. Saisir le chemin où la photo est stockée.">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach(['front'=>'Face avant','rear'=>'Face arrière','left_side'=>'Côté gauche','right_side'=>'Côté droit','dashboard'=>'Tableau de bord','vin_plate'=>'Plaque VIN'] as $k => $label)
                <x-input name="photos[{{ $k }}]" :label="$label" :value="old('photos.'.$k, $photos[$k] ?? '')" :placeholder="'photos/'.$k.'.jpg'" />
            @endforeach
        </div>
    </x-form-section>

    <x-form-section title="6. Garantie">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input type="number" name="warranty_months" label="Garantie (mois)" :value="old('warranty_months', $delivery->warranty_months)" />
            <x-input type="number" name="warranty_km" label="Garantie (km)" :value="old('warranty_km', $delivery->warranty_km)" />
        </div>
    </x-form-section>

    <x-form-section title="7. Dotation">
        @php $dot = (array) ($delivery->dotation ?? []); @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-[13px]">
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[spare_wheel]" value="1" @checked($dot['spare_wheel'] ?? false)> Roue de secours</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[jack]" value="1" @checked($dot['jack'] ?? false)> Cric</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[warning_triangle]" value="1" @checked($dot['warning_triangle'] ?? false)> Triangle</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[fire_extinguisher]" value="1" @checked($dot['fire_extinguisher'] ?? false)> Extincteur</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[tool_kit]" value="1" @checked($dot['tool_kit'] ?? false)> Trousse</label>
            <label class="flex items-center gap-2">Clefs <input type="number" name="dotation[keys]" min="0" value="{{ $dot['keys'] ?? 2 }}" class="w-16 border border-slate-200 rounded px-2 py-1"></label>
        </div>
    </x-form-section>

    <x-form-section title="8. Assurance">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="insurance_company" label="Compagnie" :value="old('insurance_company', $delivery->insurance_company)" />
            <x-input name="insurance_policy_number" label="N° police" :value="old('insurance_policy_number', $delivery->insurance_policy_number)" />
            <x-input type="date" name="insurance_start_date" label="Début" :value="old('insurance_start_date', optional($delivery->insurance_start_date)->toDateString())" />
            <x-input type="date" name="insurance_end_date" label="Fin" :value="old('insurance_end_date', optional($delivery->insurance_end_date)->toDateString())" />
        </div>
    </x-form-section>

    <x-form-section title="9. Contrôle SIVE">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
            <x-checkbox name="sive_control_done" label="Contrôle SIVE effectué" :checked="old('sive_control_done', $delivery->sive_control_done)" />
            <x-input type="date" name="sive_control_date" label="Date" :value="old('sive_control_date', optional($delivery->sive_control_date)->toDateString())" />
            <x-input type="date" name="technical_inspection_date" label="Visite technique" :value="old('technical_inspection_date', optional($delivery->technical_inspection_date)->toDateString())" class="sm:col-span-2" />
        </div>
    </x-form-section>

    <div class="flex items-center justify-end gap-3 pt-6">
        <x-btn variant="secondary" href="{{ route('f07.show', $delivery) }}">Annuler</x-btn>
        <x-btn type="submit">Enregistrer</x-btn>
    </div>
</form>
</div>
@endsection
