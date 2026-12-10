@extends('layouts.app')
@section('title', 'Nouvelle fiche de réception')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Nouvelle fiche de réception" description="Enregistrer la réception d'un véhicule livré par le concessionnaire." :back="route('f07.index')" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-5xl">

{{-- BLOC 0 : BPMN Avis de disponibilité --}}
<div class="mb-6 border-l-4 border-blue-500 bg-blue-50 px-4 py-3">
    <p class="text-[13px] font-semibold text-blue-900">BPMN étape 1 — Avis de disponibilité</p>
    <p class="text-[12px] text-blue-800 mt-1">Avant de saisir la fiche complète, le concessionnaire peut informer la DLA que le véhicule est disponible pour livraison. Cette action notifie DLA + validateur DLA + DFC + DBCG.</p>
    <form method="POST" action="{{ route('f07.notifyAvailability') }}" class="mt-3 flex gap-2 items-end">
        @csrf
        <select name="program_line_id" class="rounded border-blue-200 text-[12px] px-2 py-1" required>
            <option value="">— Choisir la ligne —</option>
            @foreach($eligible as $line)
                <option value="{{ $line->id }}">{{ $line->equipment_code ?: 'ligne' }} — {{ $line->budgeted_model_label }}</option>
            @endforeach
        </select>
        <input type="date" name="availability_notified_date" value="{{ now()->toDateString() }}" class="rounded border-blue-200 text-[12px] px-2 py-1" required>
        <button class="rounded-full text-[12px] bg-blue-600 text-white px-3 py-1 hover:bg-blue-700">Notifier la DLA</button>
    </form>
</div>

<form method="POST" action="{{ route('f07.store') }}" enctype="multipart/form-data" class="space-y-0">
    @csrf

    <x-form-section title="Ligne de programme" description="Sélectionnez la ligne du programme budgétaire qui correspond à la livraison (RG-F07-01).">
        <x-select name="program_line_id" label="Ligne" required placeholder="— Sélectionner —" help="Seules les lignes au statut « in_preparation » peuvent être réceptionnées.">
            @foreach($eligible as $line)
                <option value="{{ $line->id }}" @selected(optional($programLine)->id === $line->id)>
                    {{ $line->equipment_code ?: 'sans code' }} — {{ $line->budgeted_model_label }} — {{ $line->user_direction ?: 'direction ?' }}
                </option>
            @endforeach
        </x-select>
    </x-form-section>

    <x-form-section title="1. Livraison" description="BL, lieu, date (RG-F07-03).">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input type="date" name="availability_notified_date" label="Date mise à disposition notifiée" />
            <x-input type="date" name="delivery_date" label="Date livraison effective *" required :value="old('delivery_date', now()->toDateString())" />
            <x-input name="delivery_place" label="Lieu de livraison" placeholder="Garage SIVE Abidjan…" />
            <x-input name="delivery_bl_number" label="N° BL *" required class="font-mono" />
        </div>
    </x-form-section>

    <x-form-section title="2. Identification du véhicule" description="VIN (unique CT-F07-01), moteur, version, année.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="chassis_number" label="N° châssis (VIN) *" help="CT-F07-01 — unique dans PRIMA" class="font-mono" />
            <x-checkbox name="chassis_readable" label="VIN lisible" :checked="old('chassis_readable', true)" />
            <x-input name="engine_number" label="N° moteur" class="font-mono" />
            <x-input name="vehicle_version" label="Version / finition" placeholder="Expression, Privilège…" />
            <x-input type="number" name="manufacturing_year" label="Année fabrication" min="1900" max="2100" :value="old('manufacturing_year', now()->year)" />
            <x-input name="color_received" label="Couleur reçue" placeholder="Blanc, Argent…" />
        </div>
    </x-form-section>

    <x-form-section title="3. Caractéristiques techniques" description="Énergie, cylindrée, boîte, places, PTAC.">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-select name="energy_type" label="Type d'énergie" placeholder="—">
                @foreach(['Essence','Gasoil','Hybride','Electrique'] as $e)
                    <option value="{{ $e }}" @selected(old('energy_type') === $e)>{{ $e }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="engine_displacement_cm3" label="Cylindrée (cm³)" min="0" />
            <x-input type="number" name="fiscal_power" label="Puissance fiscale" min="0" />
            <x-select name="transmission_type" label="Boîte de vitesse" placeholder="—">
                @foreach(['Manuelle','Automatique','Semi-automatique'] as $t)
                    <option value="{{ $t }}" @selected(old('transmission_type') === $t)>{{ $t }}</option>
                @endforeach
            </x-select>
            <x-input type="number" name="seats_count" label="Nb places" min="1" max="120" />
            <x-input type="number" name="ptac_kg" label="PTAC (kg)" min="0" />
            <x-input type="number" name="payload_kg" label="Charge utile (kg)" min="0" />
            <x-input type="number" name="delivery_mileage" label="Km livraison" min="0" :value="old('delivery_mileage', 0)" />
            <x-input type="date" name="vehicle_registration_date" label="Date 1re immatriculation" />
        </div>
    </x-form-section>

    <x-form-section title="4. Documents administratifs (CT-F07-02)" description="Une checklist par catégorie bloque la validation tant que les PDF manquent.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="bl_path" label="Bon de livraison (chemin PDF)" placeholder="docs/bl.pdf" help="À venir : upload PDF. Saisir le chemin de référence pour le MVP." />
            <x-input name="conformity_certificate_path" label="Certificat de conformité" placeholder="docs/conformity.pdf" />
            <x-input name="provisional_reg_doc_path" label="Immatriculation provisoire" placeholder="docs/provisional.pdf" />
            <x-input name="grey_card_path" label="Carte grise provisoire" placeholder="docs/grey-card.pdf" />
            <x-input name="warranty_book_path" label="Carnet de garantie" placeholder="docs/warranty-book.pdf" />
            <x-input name="vignette_path" label="Vignette (optionnel)" placeholder="docs/vignette.pdf" />
        </div>
    </x-form-section>

    <x-form-section title="5. Garantie" description="Durée et kilométrage de garantie constructeur.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input type="number" name="warranty_months" label="Garantie (mois)" min="0" :value="old('warranty_months', 36)" />
            <x-input type="number" name="warranty_km" label="Garantie (km)" min="0" :value="old('warranty_km', 100000)" />
        </div>
    </x-form-section>

    <x-form-section title="6. Dotation & équipements" description="Clefs, roue de secours, outillage de bord.">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-[13px]">
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[spare_wheel]" value="1" checked> Roue de secours</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[jack]" value="1" checked> Cric</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[warning_triangle]" value="1" checked> Triangle de sécurité</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[fire_extinguisher]" value="1" checked> Extincteur</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="dotation[tool_kit]" value="1" checked> Trousse à outils</label>
            <label class="flex items-center gap-2">Clefs <input type="number" name="dotation[keys]" min="0" value="2" class="w-16 border border-slate-200 rounded px-2 py-1"></label>
        </div>
    </x-form-section>

    <x-form-section title="7. Assurance" description="Compagnie, N° police, période.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="insurance_company" label="Compagnie" placeholder="NSIA, SONAR…" />
            <x-input name="insurance_policy_number" label="N° de police" class="font-mono" />
            <x-input type="date" name="insurance_start_date" label="Début de couverture" />
            <x-input type="date" name="insurance_end_date" label="Fin de couverture" />
        </div>
    </x-form-section>

    <x-form-section title="8. Contrôle SIVE (obligatoire pour autos)" description="SIVE = Service Inspection et Visite Externe.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
            <x-checkbox name="sive_control_done" label="Contrôle SIVE effectué" :checked="old('sive_control_done')" />
            <x-input type="date" name="sive_control_date" label="Date contrôle" />
            <x-input type="date" name="technical_inspection_date" label="Date visite technique" class="sm:col-span-2" />
        </div>
    </x-form-section>

    <x-form-section title="9. Traçabilité GPS de la livraison" description="Coordonnées du point de livraison (facultatif).">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-input type="number" name="gps_latitude" step="0.000001" label="Latitude" :value="old('gps_latitude', '5.345317')" />
            <x-input type="number" name="gps_longitude" step="0.000001" label="Longitude" :value="old('gps_longitude', '-4.024429')" />
            <x-input type="number" name="gps_accuracy" step="0.01" label="Précision (m)" :value="old('gps_accuracy', '8.5')" />
        </div>
    </x-form-section>

    <div class="flex items-center justify-end gap-3 pt-6">
        <x-btn variant="secondary" href="{{ route('f07.index') }}">Annuler</x-btn>
        <x-btn type="submit">Créer la fiche</x-btn>
    </div>
</form>
</div>
@endsection
