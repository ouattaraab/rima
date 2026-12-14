@extends('layouts.app')
@section('title', 'Modifier la fiche de réception')
@section('header', 'Réception conformité')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Modifier la fiche de réception" :description="'BL n° '.$delivery->delivery_bl_number" :back="route('f07.show', $delivery)" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</x-alert>
@endif

@php
    $photos = (array) ($delivery->photos ?? []);
    $dot = (array) ($delivery->dotation ?? []);
@endphp

<form method="POST" action="{{ route('f07.update', $delivery) }}" class="space-y-4">
    @csrf
    @method('PUT')

    <x-card title="Livraison">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
            <x-input type="date" name="availability_notified_date" label="Mise à disposition notifiée" :value="old('availability_notified_date', optional($delivery->availability_notified_date)->toDateString())" />
            <x-input type="date" name="delivery_date" label="Date de livraison" required :value="old('delivery_date', optional($delivery->delivery_date)->toDateString())" />
            <x-input name="delivery_place" label="Lieu de livraison" :value="old('delivery_place', $delivery->delivery_place)" />
            <x-input name="delivery_bl_number" label="N° de bon de livraison" required :value="old('delivery_bl_number', $delivery->delivery_bl_number)" />
        </div>
    </x-card>

    <x-card title="Identification du véhicule">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="chassis_number" label="N° de châssis (VIN)" help="Doit être unique dans PRIMA." :value="old('chassis_number', $delivery->chassis_number)" />
            <x-input name="engine_number" label="N° moteur" :value="old('engine_number', $delivery->engine_number)" />
            <x-input name="vehicle_version" label="Version / finition" :value="old('vehicle_version', $delivery->vehicle_version)" />
            <x-input type="number" name="manufacturing_year" label="Année de fabrication" :value="old('manufacturing_year', $delivery->manufacturing_year)" />
            <x-input name="color_received" label="Couleur reçue" :value="old('color_received', $delivery->color_received)" />
            <x-checkbox name="chassis_readable" label="VIN lisible" :checked="old('chassis_readable', $delivery->chassis_readable)" class="self-end pb-2" />
        </div>
    </x-card>

    <x-card title="Caractéristiques techniques">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-select name="energy_type" label="Type d’énergie" placeholder="—">
                @foreach(['Essence','Gasoil','Hybride','Electrique'] as $e)
                    <option value="{{ $e }}" @selected(old('energy_type', $delivery->energy_type) === $e)>{{ $e === 'Electrique' ? 'Électrique' : $e }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="engine_displacement_cm3" label="Cylindrée (cm³)" :value="old('engine_displacement_cm3', $delivery->engine_displacement_cm3)" />
            <x-input type="number" name="fiscal_power" label="Puissance fiscale" :value="old('fiscal_power', $delivery->fiscal_power)" />
            <x-select name="transmission_type" label="Boîte de vitesses" placeholder="—">
                @foreach(['Manuelle','Automatique','Semi-automatique'] as $t)
                    <option value="{{ $t }}" @selected(old('transmission_type', $delivery->transmission_type) === $t)>{{ $t }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="seats_count" label="Nombre de places" :value="old('seats_count', $delivery->seats_count)" />
            <x-input type="number" name="ptac_kg" label="PTAC (kg)" :value="old('ptac_kg', $delivery->ptac_kg)" />
            <x-input type="number" name="payload_kg" label="Charge utile (kg)" :value="old('payload_kg', $delivery->payload_kg)" />
            <x-input type="number" name="delivery_mileage" label="Kilométrage à la livraison" :value="old('delivery_mileage', $delivery->delivery_mileage)" />
            <x-input type="date" name="vehicle_registration_date" label="Date de 1re immatriculation" :value="old('vehicle_registration_date', optional($delivery->vehicle_registration_date)->toDateString())" />
        </div>
    </x-card>

    <x-card title="Documents administratifs" description="Tous les documents obligatoires doivent être renseignés pour valider.">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="bl_path" label="Bon de livraison" :value="old('bl_path', $delivery->bl_path)" />
            <x-input name="conformity_certificate_path" label="Certificat de conformité" :value="old('conformity_certificate_path', $delivery->conformity_certificate_path)" />
            <x-input name="provisional_reg_doc_path" label="Immatriculation provisoire" :value="old('provisional_reg_doc_path', $delivery->provisional_reg_doc_path)" />
            <x-input name="grey_card_path" label="Carte grise provisoire" :value="old('grey_card_path', $delivery->grey_card_path)" />
            <x-input name="warranty_book_path" label="Carnet de garantie" :value="old('warranty_book_path', $delivery->warranty_book_path)" />
            <x-input name="vignette_path" label="Vignette (facultatif)" :value="old('vignette_path', $delivery->vignette_path)" />
        </div>
    </x-card>

    <x-card title="Photos" description="Six vues minimum : saisissez le chemin de chaque photo.">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            @foreach(['front'=>'Face avant','rear'=>'Face arrière','left_side'=>'Côté gauche','right_side'=>'Côté droit','dashboard'=>'Tableau de bord','vin_plate'=>'Plaque VIN'] as $k => $label)
                <x-input name="photos[{{ $k }}]" :label="$label" :value="old('photos.'.$k, $photos[$k] ?? '')" :placeholder="'photos/'.$k.'.jpg'" />
            @endforeach
        </div>
    </x-card>

    <x-card title="Garantie et assurance">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input type="number" name="warranty_months" label="Garantie (mois)" :value="old('warranty_months', $delivery->warranty_months)" />
            <x-input type="number" name="warranty_km" label="Garantie (km)" :value="old('warranty_km', $delivery->warranty_km)" />
            <x-input name="insurance_company" label="Compagnie d’assurance" :value="old('insurance_company', $delivery->insurance_company)" />
            <x-input name="insurance_policy_number" label="N° de police" :value="old('insurance_policy_number', $delivery->insurance_policy_number)" />
            <x-input type="date" name="insurance_start_date" label="Début de couverture" :value="old('insurance_start_date', optional($delivery->insurance_start_date)->toDateString())" />
            <x-input type="date" name="insurance_end_date" label="Fin de couverture" :value="old('insurance_end_date', optional($delivery->insurance_end_date)->toDateString())" />
        </div>
    </x-card>

    <x-card title="Dotation et équipements">
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-[13px]">
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[spare_wheel]" value="1" @checked($dot['spare_wheel'] ?? false)> Roue de secours</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[jack]" value="1" @checked($dot['jack'] ?? false)> Cric</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[warning_triangle]" value="1" @checked($dot['warning_triangle'] ?? false)> Triangle de sécurité</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[fire_extinguisher]" value="1" @checked($dot['fire_extinguisher'] ?? false)> Extincteur</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[tool_kit]" value="1" @checked($dot['tool_kit'] ?? false)> Trousse à outils</label>
            <label class="flex items-center gap-2">Clefs <input type="number" name="dotation[keys]" min="0" value="{{ $dot['keys'] ?? 2 }}" class="!w-20"></label>
        </div>
    </x-card>

    <x-card title="Contrôle SIVE">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-checkbox name="sive_control_done" label="Contrôle SIVE effectué" :checked="old('sive_control_done', $delivery->sive_control_done)" class="self-end pb-2" />
            <x-input type="date" name="sive_control_date" label="Date du contrôle" :value="old('sive_control_date', optional($delivery->sive_control_date)->toDateString())" />
            <x-input type="date" name="technical_inspection_date" label="Date de visite technique" :value="old('technical_inspection_date', optional($delivery->technical_inspection_date)->toDateString())" />
        </div>
    </x-card>

    <div class="flex items-center justify-end gap-3">
        <x-btn variant="outline" :href="route('f07.show', $delivery)">Annuler</x-btn>
        <x-btn type="submit">Enregistrer</x-btn>
    </div>
</form>
</div>
@endsection
