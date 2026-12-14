@extends('layouts.app')
@section('title', 'Nouvelle fiche de réception')
@section('header', 'Réception conformité')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Nouvelle fiche de réception" description="Enregistrez la réception d’un véhicule livré par le concessionnaire." :back="route('f07.index')" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</x-alert>
@endif

<div class="space-y-4">

<x-card title="Avis de disponibilité" description="Facultatif : signale que le véhicule est prêt à être livré (notifie la DLA, la DFC et la DBCG).">
    <form method="POST" action="{{ route('f07.notifyAvailability') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
        @csrf
        <x-form-field label="Ligne de programme" for="avis_ligne">
            <select name="program_line_id" id="avis_ligne" required>
                <option value="">— Choisir la ligne —</option>
                @foreach($eligible as $line)
                    <option value="{{ $line->id }}">{{ $line->equipment_code ?: 'ligne' }} — {{ $line->budgeted_model_label }}</option>
                @endforeach
            </select>
        </x-form-field>
        <x-form-field label="Date de mise à disposition" for="avis_date">
            <input type="date" id="avis_date" name="availability_notified_date" value="{{ now()->toDateString() }}" required>
        </x-form-field>
        <div class="md:justify-self-start">
            <x-btn type="submit" variant="secondary" icon="notification-01">Notifier la DLA</x-btn>
        </div>
    </form>
</x-card>

<form method="POST" action="{{ route('f07.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf

    <x-card title="Ligne de programme" description="Ligne du programme budgétaire correspondant à la livraison.">
        <x-select name="program_line_id" label="Ligne" required placeholder="— Sélectionner —" help="Seules les lignes en préparation peuvent être réceptionnées.">
            @foreach($eligible as $line)
                <option value="{{ $line->id }}" @selected(optional($programLine)->id === $line->id)>
                    {{ $line->equipment_code ?: 'sans code' }} — {{ $line->budgeted_model_label }} — {{ $line->user_direction ?: 'direction ?' }}
                </option>
            @endforeach
        </x-select>
    </x-card>

    <x-card title="Livraison">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
            <x-input type="date" name="availability_notified_date" label="Mise à disposition notifiée" />
            <x-input type="date" name="delivery_date" label="Date de livraison" required :value="old('delivery_date', now()->toDateString())" />
            <x-input name="delivery_place" label="Lieu de livraison" placeholder="Garage SIVE Abidjan…" />
            <x-input name="delivery_bl_number" label="N° de bon de livraison" required />
        </div>
    </x-card>

    <x-card title="Identification du véhicule">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="chassis_number" label="N° de châssis (VIN)" help="Doit être unique dans PRIMA." />
            <x-input name="engine_number" label="N° moteur" />
            <x-input name="vehicle_version" label="Version / finition" placeholder="Expression, Privilège…" />
            <x-input type="number" name="manufacturing_year" label="Année de fabrication" min="1900" max="2100" :value="old('manufacturing_year', now()->year)" />
            <x-input name="color_received" label="Couleur reçue" placeholder="Blanc, Argent…" />
            <x-checkbox name="chassis_readable" label="VIN lisible" :checked="old('chassis_readable', true)" class="self-end pb-2" />
        </div>
    </x-card>

    <x-card title="Caractéristiques techniques">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-select name="energy_type" label="Type d’énergie" placeholder="—">
                @foreach(['Essence','Gasoil','Hybride','Electrique'] as $e)
                    <option value="{{ $e }}" @selected(old('energy_type') === $e)>{{ $e === 'Electrique' ? 'Électrique' : $e }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="engine_displacement_cm3" label="Cylindrée (cm³)" min="0" />
            <x-input type="number" name="fiscal_power" label="Puissance fiscale" min="0" />
            <x-select name="transmission_type" label="Boîte de vitesses" placeholder="—">
                @foreach(['Manuelle','Automatique','Semi-automatique'] as $t)
                    <option value="{{ $t }}" @selected(old('transmission_type') === $t)>{{ $t }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="seats_count" label="Nombre de places" min="1" max="120" />
            <x-input type="number" name="ptac_kg" label="PTAC (kg)" min="0" />
            <x-input type="number" name="payload_kg" label="Charge utile (kg)" min="0" />
            <x-input type="number" name="delivery_mileage" label="Kilométrage à la livraison" min="0" :value="old('delivery_mileage', 0)" />
            <x-input type="date" name="vehicle_registration_date" label="Date de 1re immatriculation" />
        </div>
    </x-card>

    <x-card title="Documents administratifs" description="La validation reste bloquée tant que les documents obligatoires manquent.">
        <p class="text-[12px] text-slate-500 mb-3">Saisissez le chemin de référence de chaque PDF (l’envoi de fichiers n’est pas encore disponible).</p>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="bl_path" label="Bon de livraison" placeholder="docs/bl.pdf" />
            <x-input name="conformity_certificate_path" label="Certificat de conformité" placeholder="docs/conformity.pdf" />
            <x-input name="provisional_reg_doc_path" label="Immatriculation provisoire" placeholder="docs/provisional.pdf" />
            <x-input name="grey_card_path" label="Carte grise provisoire" placeholder="docs/grey-card.pdf" />
            <x-input name="warranty_book_path" label="Carnet de garantie" placeholder="docs/warranty-book.pdf" />
            <x-input name="vignette_path" label="Vignette (facultatif)" placeholder="docs/vignette.pdf" />
        </div>
    </x-card>

    <x-card title="Garantie et assurance">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input type="number" name="warranty_months" label="Garantie (mois)" min="0" :value="old('warranty_months', 36)" />
            <x-input type="number" name="warranty_km" label="Garantie (km)" min="0" :value="old('warranty_km', 100000)" />
            <x-input name="insurance_company" label="Compagnie d’assurance" placeholder="NSIA, SONAR…" />
            <x-input name="insurance_policy_number" label="N° de police" />
            <x-input type="date" name="insurance_start_date" label="Début de couverture" />
            <x-input type="date" name="insurance_end_date" label="Fin de couverture" />
        </div>
    </x-card>

    <x-card title="Dotation et équipements">
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-[13px]">
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[spare_wheel]" value="1" checked> Roue de secours</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[jack]" value="1" checked> Cric</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[warning_triangle]" value="1" checked> Triangle de sécurité</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[fire_extinguisher]" value="1" checked> Extincteur</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[tool_kit]" value="1" checked> Trousse à outils</label>
            <label class="flex items-center gap-2">Clefs <input type="number" name="dotation[keys]" min="0" value="2" class="!w-20"></label>
        </div>
    </x-card>

    <x-card title="Contrôle SIVE" description="Service Inspection et Visite Externe — obligatoire pour les autos.">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-checkbox name="sive_control_done" label="Contrôle SIVE effectué" :checked="old('sive_control_done')" class="self-end pb-2" />
            <x-input type="date" name="sive_control_date" label="Date du contrôle" />
            <x-input type="date" name="technical_inspection_date" label="Date de visite technique" />
        </div>
    </x-card>

    <x-card title="Position GPS de la livraison" description="Facultatif.">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-input type="number" name="gps_latitude" step="0.000001" label="Latitude" :value="old('gps_latitude', '5.345317')" />
            <x-input type="number" name="gps_longitude" step="0.000001" label="Longitude" :value="old('gps_longitude', '-4.024429')" />
            <x-input type="number" name="gps_accuracy" step="0.01" label="Précision (m)" :value="old('gps_accuracy', '8.5')" />
        </div>
    </x-card>

    <div class="flex items-center justify-end gap-3">
        <x-btn variant="outline" :href="route('f07.index')">Annuler</x-btn>
        <x-btn type="submit">Créer la fiche</x-btn>
    </div>
</form>
</div>
</div>
@endsection
