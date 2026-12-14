@extends('layouts.app')

@section('title', 'Modifier le véhicule')
@section('header', 'Modifier le véhicule')

@section('content')
<script>
    window.__vehicleModels = @json($vehicleModels->map(fn($m) => ['name' => $m->name, 'brand' => $m->brand?->name ?? '', 'category' => $m->category])->values());

    // Validation logic extracted from x-data to avoid HTML attribute parsing issues
    // liveMode = true when called from input/change events (no submit blocking, no scroll)
    window.__validateVehicleEdit = function(component, e, liveMode) {
        component.errors = {};
        component.warnings = {};
        var refs = component.$refs;

        // BLOQUANT : seul le motif est obligatoire pour un update
        var reason = document.querySelector('textarea[name="modification_reason"]');
        if (!reason || reason.value.trim().length < 5) {
            component.errors.modification_reason = 'Le motif de modification est obligatoire (min. 5 caracteres).';
        }

        // NON-BLOQUANT : avertissements

        if (!(refs.brand && refs.brand.value || '').trim()) {
            component.warnings.brand = 'Marque non renseignee — recommandee pour toute fiche vehicule.';
        }
        if (!(refs.model && refs.model.value || '').trim()) {
            component.warnings.model = 'Modele non renseigne — recommande pour toute fiche vehicule.';
        }

        if (refs.mileage && refs.mileage.value !== '' && parseInt(refs.mileage.value) < 1) {
            component.warnings.mileage = 'Le kilometrage devrait etre strictement positif.';
        }

        if (refs.seats_count && refs.seats_count.value !== '') {
            var seats = parseInt(refs.seats_count.value);
            var maxSeats = component.vehicleType === 'Moto' ? 2 : (component.category === 'Camion' ? 10 : 7);
            if (seats < 1) {
                component.warnings.seats_count = 'Le nombre de places devrait etre superieur a 0.';
            } else if (seats > maxSeats) {
                component.warnings.seats_count = 'Le nombre de places depasse la limite de ' + maxSeats + ' pour cette categorie.';
            }
        }

        if (['Camion', 'Pick-up'].indexOf(component.category) !== -1) {
            if (!refs.load_capacity || !refs.load_capacity.value || parseInt(refs.load_capacity.value) < 1) {
                component.warnings.load_capacity = 'La charge utile est recommandee pour les Camions et Pick-up.';
            }
        }

        if (component.vehicleType === 'Auto' && (!refs.transmission || !refs.transmission.value)) {
            component.warnings.transmission = 'La transmission est recommandee pour les vehicules de type Auto.';
        }

        if (component.vehicleType === 'Moto' && refs.transmission && refs.transmission.value) {
            component.warnings.transmission = "La transmission n'est normalement pas applicable aux Motos.";
        }

        if (['En service', 'En reparation'].indexOf(component.status) !== -1 && !((refs.structure_ci && refs.structure_ci.value || '').trim())) {
            component.warnings.structure_ci = "Le centre d'imputation (structure) est recommande pour les vehicules en service ou en reparation.";
        }

        if (component.status === 'En service' && (component.isInsured === '0' || !component.isInsured)) {
            component.warnings.is_insured = "L'assurance est fortement recommandee pour les vehicules en service.";
        }

        if (component.isInsured === '1' || component.isInsured === true) {
            if (!(refs.insurance_company && refs.insurance_company.value || '').trim()) {
                component.warnings.insurance_company = "La compagnie d'assurance n'est pas renseignee.";
            }
            if (!(refs.policy_number && refs.policy_number.value || '').trim()) {
                component.warnings.policy_number = "Le numero de police d'assurance n'est pas renseigne.";
            }
            if (!refs.insurance_start_date || !refs.insurance_start_date.value) {
                component.warnings.insurance_start_date = "La date de debut d'assurance n'est pas renseignee.";
            }
            if (!refs.insurance_end_date || !refs.insurance_end_date.value) {
                component.warnings.insurance_end_date = "La date de fin d'assurance n'est pas renseignee.";
            }
        }

        if (refs.insurance_start_date && refs.insurance_start_date.value && refs.insurance_end_date && refs.insurance_end_date.value) {
            if (refs.insurance_end_date.value <= refs.insurance_start_date.value) {
                component.warnings.insurance_end_date = "La date de fin d'assurance devrait etre posterieure a la date de debut.";
            }
        }

        if (component.vehicleType !== 'Moto' && refs.commissioning_date && refs.commissioning_date.value && refs.technical_inspection_date && refs.technical_inspection_date.value) {
            if (refs.technical_inspection_date.value < refs.commissioning_date.value) {
                component.warnings.technical_inspection_date = 'La date de controle technique est anterieure a la mise en circulation.';
            }
        }

        if (refs.commissioning_date && refs.commissioning_date.value && refs.insurance_start_date && refs.insurance_start_date.value) {
            if (refs.insurance_start_date.value < refs.commissioning_date.value) {
                component.warnings.insurance_start_date = "La date de debut d'assurance est anterieure a la mise en circulation.";
            }
        }

        if (refs.user_matricule && refs.user_matricule.value && !/^[A-Za-z0-9]{7}$/.test(refs.user_matricule.value)) {
            component.warnings.user_matricule = 'Le matricule devrait comporter exactement 7 caracteres alphanumeriques.';
        }

        if (component.category === 'Pick-up' && (!refs.has_roll_bars || !refs.has_roll_bars.value)) {
            component.warnings.has_roll_bars = "L'indication des arceaux est recommandee pour les Pick-up.";
        }

        if (refs.version && refs.version.value && component.category !== 'Berline') {
            component.warnings.version = 'La version ne concerne normalement que les Berlines.';
        }

        if (refs.special_equipment && refs.special_equipment.value && component.category !== 'Camion') {
            component.warnings.special_equipment = 'Les equipements speciaux ne concernent normalement que les Camions.';
        }

        component.showWarningsBanner = Object.keys(component.warnings).length > 0;

        // En mode live (input/change), on ne bloque rien et on ne scrolle pas
        if (liveMode) return;

        // Au submit : scroll UNIQUEMENT s'il y a des erreurs bloquantes (pas les warnings)
        // Les warnings sont deja visibles en live — l'utilisateur les a deja vus
        if (Object.keys(component.errors).length) {
            setTimeout(function() {
                // Priorite au textarea du motif si c'est cette erreur
                var target = null;
                if (component.errors.modification_reason) {
                    target = document.getElementById('modification-reason-input');
                }
                if (!target) {
                    target = document.querySelector('.border-red-400, .bg-red-50');
                }
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (target.focus) target.focus();
                }
            }, 50);
        }

        // Seules les erreurs bloquent le submit
        if (Object.keys(component.errors).length) {
            e.preventDefault();
            return;
        }
    };

    // Déclenche une validation live au fur et à mesure
    window.__liveValidateVehicleEdit = function(component) {
        // Ne pas bloquer l'input, juste recalculer les warnings
        window.__validateVehicleEdit(component, null, true);
    };
</script>
<div class="mx-auto max-w-4xl" x-data="{
    vehicleType: '{{ old('vehicle_type', $vehicle->vehicle_type) }}',
    category: '{{ old('category', $vehicle->category) }}',
    status: '{{ old('status', $vehicle->status) }}',
    isInsured: '{{ old('is_insured', $vehicle->is_insured) ? '1' : '0' }}',
    selectedBrand: '{{ old('brand', $vehicle->brand) }}',
    allModels: window.__vehicleModels,
    get filteredModels() {
        if (!this.selectedBrand) return this.allModels;
        return this.allModels.filter(m => m.brand === this.selectedBrand);
    },
    errors: {},
    warnings: {},
    showWarningsBanner: false,
    get warningsList() { return Object.values(this.warnings); },
    validate(e) { window.__validateVehicleEdit(this, e); }
}">

    {{-- Back link --}}
    <a href="{{ route('vehicles.show', $vehicle) }}" class="inline-flex items-center gap-1.5 text-[12px] text-slate-500 underline hover:text-slate-900 transition mb-6">
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Retour à la fiche
    </a>

    <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" enctype="multipart/form-data" novalidate
          @submit="validate($event)"
          @input.debounce.300ms="window.__liveValidateVehicleEdit($data)"
          @change="window.__liveValidateVehicleEdit($data)"
          x-init="setTimeout(() => window.__liveValidateVehicleEdit($data), 100)">
        @csrf
        @method('PUT')

        @if($errors->any())
        <div class="mb-6 px-4 py-3 bg-red-50 border border-red-200">
            <p class="text-[13px] font-semibold text-red-700 mb-2">Des erreurs de cohérence ont été détectées :</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li class="text-[12px] text-red-600">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Bandeau d'avertissements (non-bloquants) --}}
        <div id="edit-warnings-banner" x-show="showWarningsBanner && warningsList.length > 0" x-cloak class="mb-6 px-4 py-3 bg-amber-50 border border-amber-300">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                <div class="flex-1">
                    <p class="text-[13px] font-semibold text-amber-800 mb-1.5">Avertissements détectés — la sauvegarde reste possible</p>
                    <p class="text-[11px] text-amber-700 mb-2">Vérifiez ces points. Si tout est intentionnel, vous pouvez cliquer à nouveau sur "Enregistrer les modifications" pour sauvegarder.</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        <template x-for="warning in warningsList" :key="warning">
                            <li class="text-[12px] text-amber-800" x-text="warning"></li>
                        </template>
                    </ul>
                </div>
                <button type="button" @click="showWarningsBanner = false" class="text-amber-600 hover:text-amber-800 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Motif de modification --}}
        <div class="border-b border-slate-200 pb-6 mb-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Motif de modification</p>
                    <p class="text-[12px] text-slate-400 mt-1">Obligatoire pour toute modification d'une fiche validée</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Motif <span class="text-red-500">*</span></label>
                    <textarea name="modification_reason" id="modification-reason-input" rows="2" maxlength="500" placeholder="Raison de la modification..."
                        class="w-full px-3 py-2 border bg-white text-[13px] text-slate-900 placeholder-slate-300 focus:outline-none focus:ring-0 transition"
                        :class="errors.modification_reason ? 'border-red-400 bg-red-50 focus:border-red-500' : 'border-slate-200 focus:border-[#2DB56B]'">{{ old('modification_reason') }}</textarea>
                    <p x-show="errors.modification_reason" x-text="errors.modification_reason" x-cloak class="text-[12px] text-red-500 mt-1 font-medium"></p>
                    @error('modification_reason')<p class="text-[12px] text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Identification --}}
        <div class="border-b border-slate-200 pb-6 mb-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1">Informations générales du véhicule</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Type</label>
                        <select name="vehicle_type" x-model="vehicleType" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            @foreach(['Auto','Moto'] as $t)
                                <option value="{{ $t }}" {{ old('vehicle_type', $vehicle->vehicle_type) == $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Catégorie</label>
                        <select name="category" x-model="category" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->name }}" {{ old('category', $vehicle->category) == $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Marque <span class="text-red-500">*</span></label>
                        <select name="brand" x-ref="brand" x-model="selectedBrand"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.brand ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="">-- Sélectionner --</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->name }}" {{ old('brand', $vehicle->brand) == $brand->name ? 'selected' : '' }}>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                        <p x-show="errors.brand" x-text="errors.brand" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Modèle <span class="text-red-500">*</span></label>
                        <select name="model" x-ref="model"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.model ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="">-- Sélectionner --</option>
                            <template x-for="m in filteredModels" :key="m.name">
                                <option :value="m.name" x-text="m.name" :selected="m.name === '{{ old('model', $vehicle->model) }}'"></option>
                            </template>
                        </select>
                        <p x-show="errors.model" x-text="errors.model" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Version</label>
                        <input type="text" name="version" x-ref="version" maxlength="50" value="{{ old('version', $vehicle->version) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.version ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.version" x-text="errors.version" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Couleur</label>
                        <select name="color" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            @foreach(['Blanc','Noir','Gris','Bleu','Rouge','Vert','Jaune','Beige','Marron','Autre'] as $c)
                                <option value="{{ $c }}" {{ old('color', $vehicle->color) == $c ? 'selected' : '' }}>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date mise en circulation</label>
                        <input type="date" name="commissioning_date" x-ref="commissioning_date" max="{{ date('Y-m-d') }}" value="{{ old('commissioning_date', $vehicle->commissioning_date?->format('Y-m-d')) }}" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Type contrat</label>
                        <select name="contract_type" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            @foreach(['Sous contrat','Flotte'] as $c)
                                <option value="{{ $c }}" {{ old('contract_type', $vehicle->contract_type) == $c ? 'selected' : '' }}>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Immatriculation --}}
        <div class="border-b border-slate-200 pb-6 mb-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Immatriculation</p>
                    <p class="text-[12px] text-slate-400 mt-1">Numéros d'identification</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Immatriculation définitive</label>
                        <input type="text" name="registration_number" maxlength="10" pattern="[A-Za-z0-9\s\-]+" value="{{ old('registration_number', $vehicle->registration_number) }}" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Immatriculation provisoire</label>
                        <input type="text" name="temporary_registration" maxlength="25" pattern="[A-Za-z0-9\s\-]+" value="{{ old('temporary_registration', $vehicle->temporary_registration) }}" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">N chassis</label>
                        <input type="text" name="chassis_number" maxlength="30" pattern="[A-Za-z0-9]+" value="{{ old('chassis_number', $vehicle->chassis_number) }}" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 font-mono focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Chassis lisible</label>
                        <select name="chassis_readable" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            <option value="1" {{ old('chassis_readable', $vehicle->chassis_readable) ? 'selected' : '' }}>Oui</option>
                            <option value="0" {{ !old('chassis_readable', $vehicle->chassis_readable) ? 'selected' : '' }}>Non</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Technique --}}
        <div class="border-b border-slate-200 pb-6 mb-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Technique</p>
                    <p class="text-[12px] text-slate-400 mt-1">Caractéristiques techniques</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Carburant</label>
                        <select name="fuel_type" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            @foreach(['Essence','Gasoil','Hybride','Electrique'] as $f)
                                <option value="{{ $f }}" {{ old('fuel_type', $vehicle->fuel_type) == $f ? 'selected' : '' }}>{{ $f }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="vehicleType === 'Auto'">
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Transmission</label>
                        <select name="transmission" x-ref="transmission"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.transmission ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="">-</option>
                            @foreach(['Automatique','Manuelle'] as $t)
                                <option value="{{ $t }}" {{ old('transmission', $vehicle->transmission) == $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                        <p x-show="errors.transmission" x-text="errors.transmission" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div x-show="vehicleType === 'Moto'">
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Cylindrée (cm3)</label>
                        <input type="number" name="engine_displacement" min="50" max="99999" value="{{ old('engine_displacement', $vehicle->engine_displacement) }}" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                    </div>
                    <div x-show="vehicleType === 'Auto'">
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Puissance fiscale (CV)</label>
                        <input type="number" name="fiscal_power" min="1" max="999" value="{{ old('fiscal_power', $vehicle->fiscal_power) }}" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Nb places <span class="text-slate-300 font-normal" x-text="'(max ' + (vehicleType === 'Moto' ? '2' : (category === 'Camion' ? '10' : '7')) + ')'"></span>
                        </label>
                        <input type="number" name="seats_count" x-ref="seats_count" min="1"
                               :max="vehicleType === 'Moto' ? 2 : (category === 'Camion' ? 10 : 7)"
                               value="{{ old('seats_count', $vehicle->seats_count) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.seats_count ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.seats_count" x-text="errors.seats_count" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Charge utile (kg)</label>
                        <input type="number" name="load_capacity" x-ref="load_capacity" min="1" max="99999" value="{{ old('load_capacity', $vehicle->load_capacity) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.load_capacity ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.load_capacity" x-text="errors.load_capacity" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Kilométrage</label>
                        <input type="number" name="mileage" x-ref="mileage" min="1" max="9999999" value="{{ old('mileage', $vehicle->mileage) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.mileage ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.mileage" x-text="errors.mileage" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Statut véhicule</label>
                        <select name="status" x-model="status" class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            @foreach(['En service','En reparation','Reforme','Cede'] as $s)
                                <option value="{{ $s }}" {{ old('status', $vehicle->status) == $s ? 'selected' : '' }}>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Structure / CI</label>
                        <select name="structure_ci" x-ref="structure_ci"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.structure_ci ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="">-- Sélectionner --</option>
                            @foreach($structures as $structure)
                                <option value="{{ $structure->code }}" {{ old('structure_ci', $vehicle->structure_ci) == $structure->code ? 'selected' : '' }}>{{ $structure->display_label }}</option>
                            @endforeach
                        </select>
                        <p x-show="errors.structure_ci" x-text="errors.structure_ci" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Arceaux de sécurité</label>
                        <select name="has_roll_bars" x-ref="has_roll_bars"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.has_roll_bars ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="">-</option>
                            <option value="1" {{ old('has_roll_bars', $vehicle->has_roll_bars) === true ? 'selected' : '' }}>Oui</option>
                            <option value="0" {{ old('has_roll_bars', $vehicle->has_roll_bars) === false ? 'selected' : '' }}>Non</option>
                        </select>
                        <p x-show="errors.has_roll_bars" x-text="errors.has_roll_bars" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div x-show="category === 'Pick-up'" x-cloak>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Type de cabine *</label>
                        <select name="cabin_type"
                                class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                            <option value="">-</option>
                            @foreach(['Simple cabine','Double cabine'] as $ct)
                                <option value="{{ $ct }}" {{ old('cabin_type', $vehicle->cabin_type) == $ct ? 'selected' : '' }}>{{ $ct }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Équipements spéciaux</label>
                        <input type="text" name="special_equipment" x-ref="special_equipment" maxlength="100" value="{{ old('special_equipment', $vehicle->special_equipment) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.special_equipment ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.special_equipment" x-text="errors.special_equipment" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div x-show="vehicleType !== 'Moto'">
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date contrôle technique</label>
                        <input type="date" name="technical_inspection_date" x-ref="technical_inspection_date" max="{{ date('Y-m-d') }}" value="{{ old('technical_inspection_date', $vehicle->technical_inspection_date?->format('Y-m-d')) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.technical_inspection_date ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.technical_inspection_date" x-text="errors.technical_inspection_date" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Assurance --}}
        <div class="border-b border-slate-200 pb-6 mb-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Assurance</p>
                    <p class="text-[12px] text-slate-400 mt-1">Informations réglementaires</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Assuré</label>
                        <select name="is_insured" x-model="isInsured"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.is_insured ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="1" {{ old('is_insured', $vehicle->is_insured) ? 'selected' : '' }}>Oui</option>
                            <option value="0" {{ !old('is_insured', $vehicle->is_insured) ? 'selected' : '' }}>Non</option>
                        </select>
                        <p x-show="errors.is_insured" x-text="errors.is_insured" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Compagnie</label>
                        <select name="insurance_company" x-ref="insurance_company"
                                class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                                :class="errors.insurance_company ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                            <option value="">-- Sélectionner --</option>
                            @foreach($insuranceCompanies as $ic)
                                <option value="{{ $ic->name }}" {{ old('insurance_company', $vehicle->insurance_company) == $ic->name ? 'selected' : '' }}>{{ $ic->name }}</option>
                            @endforeach
                        </select>
                        <p x-show="errors.insurance_company" x-text="errors.insurance_company" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">N police</label>
                        <input type="text" name="policy_number" x-ref="policy_number" maxlength="30" value="{{ old('policy_number', $vehicle->policy_number) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.policy_number ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.policy_number" x-text="errors.policy_number" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Début assurance</label>
                        <input type="date" name="insurance_start_date" x-ref="insurance_start_date" value="{{ old('insurance_start_date', $vehicle->insurance_start_date?->format('Y-m-d')) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.insurance_start_date ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.insurance_start_date" x-text="errors.insurance_start_date" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Fin assurance</label>
                        <input type="date" name="insurance_end_date" x-ref="insurance_end_date" value="{{ old('insurance_end_date', $vehicle->insurance_end_date?->format('Y-m-d')) }}"
                               class="w-full h-10 px-3 border bg-white text-[13px] text-slate-900 focus:outline-none focus:ring-0 transition"
                               :class="errors.insurance_end_date ? 'border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'">
                        <p x-show="errors.insurance_end_date" x-text="errors.insurance_end_date" class="text-[12px] text-red-500 mt-1"></p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Conducteurs (multi-driver Alpine.js) --}}
        <div class="border-b border-slate-200 pb-6 mb-6"
             x-data="{
                drivers: @js(
                    (function() use ($vehicle) {
                        // Build license photo lookup
                        $licensePhotos = $vehicle->photos
                            ->filter(fn($p) => str_starts_with($p->photo_type ?? '', 'driver_license') || str_starts_with($p->photo_type ?? '', 'DRIVER_LICENSE'))
                            ->values();

                        if ($vehicle->drivers->count() > 0) {
                            return $vehicle->drivers->map(function($d, $i) use ($licensePhotos) {
                                $photo = $licensePhotos[$i] ?? null;
                                return [
                                    'direction' => $d->direction,
                                    'matricule' => $d->matricule,
                                    'driver_license' => $d->driver_license,
                                    'is_primary' => $d->is_primary,
                                    'license_photo_url' => $photo ? \Storage::url($photo->file_path) : null,
                                ];
                            })->values()->toArray();
                        } elseif ($vehicle->user_matricule) {
                            $photo = $licensePhotos->first();
                            return [[
                                'direction' => $vehicle->user_direction ?? '',
                                'matricule' => $vehicle->user_matricule ?? '',
                                'driver_license' => $vehicle->user_driver_license ?? '',
                                'is_primary' => true,
                                'license_photo_url' => $photo ? \Storage::url($photo->file_path) : null,
                            ]];
                        }
                        return [];
                    })()
                ),
                addDriver() {
                    this.drivers.push({ direction: '', matricule: '', driver_license: '', is_primary: this.drivers.length === 0, license_photo_url: null });
                },
                removeDriver(index) {
                    const wasPrimary = this.drivers[index].is_primary;
                    this.drivers.splice(index, 1);
                    if (wasPrimary && this.drivers.length > 0) {
                        this.drivers[0].is_primary = true;
                    }
                },
                setPrimary(index) {
                    this.drivers.forEach((d, i) => d.is_primary = (i === index));
                }
             }">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Conducteurs</p>
                    <p class="text-[12px] text-slate-400 mt-1">Conducteurs affectes au vehicule</p>
                </div>
                <div class="lg:col-span-2 space-y-3">
                    <template x-for="(driver, index) in drivers" :key="index">
                        <div class="p-4 rounded-lg border transition-colors"
                             :class="driver.is_primary ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200'">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 flex items-center justify-center rounded-full text-[10px] font-bold text-white"
                                          :class="driver.is_primary ? 'bg-emerald-500' : 'bg-slate-400'" x-text="index + 1"></span>
                                    <span x-show="driver.is_primary" class="text-[11px] font-semibold text-emerald-700 uppercase">Principal</span>
                                    <button x-show="!driver.is_primary" type="button" @click="setPrimary(index)"
                                            class="text-[11px] text-slate-500 hover:text-emerald-600 underline">Definir comme principal</button>
                                </div>
                                <button type="button" @click="removeDriver(index)" x-show="drivers.length > 1"
                                        class="text-[11px] text-red-500 hover:text-red-700 font-medium">
                                    <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    Supprimer
                                </button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">CI / Structure</label>
                                    <select :name="'drivers[' + index + '][direction]'" x-model="driver.direction"
                                            class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                                        <option value="">-- Selectionner --</option>
                                        @foreach($structures as $structure)
                                            <option value="{{ $structure->code }}">{{ $structure->display_label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Matricule</label>
                                    <input type="text" :name="'drivers[' + index + '][matricule]'" x-model="driver.matricule"
                                           maxlength="7" pattern="[A-Za-z0-9]{7}" placeholder="ABC1234"
                                           class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0 uppercase">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">N permis</label>
                                    <input type="text" :name="'drivers[' + index + '][driver_license]'" x-model="driver.driver_license"
                                           maxlength="50"
                                           class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-[#2DB56B] focus:ring-0">
                                </div>
                            </div>
                            {{-- Photo permis conducteur --}}
                            <div class="mt-3 pt-3 border-t border-dashed border-slate-200" x-data="{ newSrc: null }">
                                <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Photo du permis</label>
                                <div class="inline-block">
                                    {{-- Miniature --}}
                                    <div class="mb-1.5" x-show="driver.license_photo_url || newSrc">
                                        <img :src="newSrc || driver.license_photo_url" alt="Permis"
                                             class="w-full h-20 object-cover"
                                             :class="newSrc ? 'border-2 border-[#2DB56B]' : 'border border-slate-200'">
                                        <p class="text-[10px] font-medium mt-0.5"
                                           :class="newSrc ? 'text-[#2DB56B]' : 'text-emerald-600'"
                                           x-text="newSrc ? 'Nouvelle photo' : 'Photo actuelle'"></p>
                                    </div>
                                    <div class="mb-1.5" x-show="!driver.license_photo_url && !newSrc">
                                        <p class="text-[11px] text-slate-400 italic">Aucune photo</p>
                                    </div>
                                    {{-- Bouton --}}
                                    <label class="flex items-center justify-center gap-1.5 w-full px-3 py-1.5 border border-dashed border-slate-300 cursor-pointer hover:border-[#2DB56B] hover:bg-slate-50/50 transition">
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                                        <span class="text-[11px] text-slate-500" x-text="(driver.license_photo_url || newSrc) ? 'Remplacer' : 'Choisir une photo'"></span>
                                        <input type="file" :name="'driver_license_photos[' + index + ']'" accept="image/jpeg,image/png,image/webp" class="hidden"
                                               x-ref="licenseInput"
                                               @@change="if($event.target.files[0]){var r=new FileReader();r.onload=function(e){newSrc=e.target.result};r.readAsDataURL($event.target.files[0])}">
                                    </label>
                                </div>
                            </div>
                            <input type="hidden" :name="'drivers[' + index + '][is_primary]'" :value="driver.is_primary ? '1' : '0'">
                        </div>
                    </template>

                    {{-- Empty state --}}
                    <div x-show="drivers.length === 0" class="text-center py-6 text-slate-400 text-[13px]">
                        Aucun conducteur. Cliquez sur le bouton ci-dessous pour en ajouter.
                    </div>

                    {{-- Add driver button --}}
                    <button type="button" @click="addDriver()"
                            class="w-full py-2.5 border-2 border-dashed border-slate-300 rounded-lg text-[13px] font-medium text-slate-500 hover:border-[#2DB56B] hover:text-[#2DB56B] transition">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                        Ajouter un conducteur
                    </button>
                </div>
            </div>
        </div>

        {{-- Beneficiaire (un seul par vehicule) --}}
        <div class="border-b border-slate-200 pb-6 mb-6"
             x-data="{
                beneficiary: @js(
                    (function() use ($vehicle) {
                        if ($vehicle->beneficiaries->count() > 0) {
                            $b = $vehicle->beneficiaries->where('is_primary', true)->first() ?: $vehicle->beneficiaries->first();
                            return [
                                'direction' => $b->direction,
                                'matricule' => $b->matricule,
                                'driver_license' => $b->driver_license,
                            ];
                        }
                        if ($vehicle->drivers->count() > 0) {
                            $primary = $vehicle->drivers->where('is_primary', true)->first() ?: $vehicle->drivers->first();
                            return [
                                'direction' => $primary->direction,
                                'matricule' => $primary->matricule,
                                'driver_license' => $primary->driver_license,
                            ];
                        }
                        return ['direction' => '', 'matricule' => '', 'driver_license' => ''];
                    })()
                )
             }">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Beneficiaire</p>
                    <p class="text-[12px] text-slate-400 mt-1">Agent beneficiaire du vehicule (un seul par vehicule)</p>
                </div>
                <div class="lg:col-span-2">
                    <div class="p-4 rounded-lg border bg-amber-50 border-amber-200">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">CI / Structure</label>
                                <select name="beneficiaries[0][direction]" x-model="beneficiary.direction"
                                        class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-amber-500 focus:ring-0">
                                    <option value="">-- Selectionner --</option>
                                    @foreach($structures as $structure)
                                        <option value="{{ $structure->code }}">{{ $structure->display_label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Matricule</label>
                                <input type="text" name="beneficiaries[0][matricule]" x-model="beneficiary.matricule"
                                       maxlength="7" pattern="[A-Za-z0-9]{7}" placeholder="ABC1234"
                                       class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-amber-500 focus:ring-0 uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">N permis</label>
                                <input type="text" name="beneficiaries[0][driver_license]" x-model="beneficiary.driver_license"
                                       maxlength="50"
                                       class="w-full h-10 px-3 border border-slate-200 bg-white text-[13px] text-slate-900 focus:outline-none focus:border-amber-500 focus:ring-0">
                            </div>
                        </div>
                        <input type="hidden" name="beneficiaries[0][is_primary]" value="1">
                    </div>
                </div>
            </div>
        </div>


        {{-- Photos --}}
        <div class="border-t border-dashed border-slate-200 pt-5">
            <h3 class="text-[13px] font-semibold text-slate-900 uppercase tracking-wide mb-4">Photos du vehicule</h3>

            @php
                // Regles par type de vehicule
                $isAuto = $vehicle->vehicle_type === 'Auto';
                $isMoto = $vehicle->vehicle_type === 'Moto';

                if ($isMoto) {
                    $photoTypes = [
                        'rear' => ['label' => 'Photo arriere', 'required' => true],
                        'registration_card' => ['label' => 'Carte grise', 'required' => true],
                        'other' => ['label' => 'Autre', 'required' => false],
                    ];
                } else {
                    $photoTypes = [
                        'front' => ['label' => 'Photo avant', 'required' => true],
                        'side' => ['label' => 'Photo laterale', 'required' => true],
                        'rear' => ['label' => 'Photo arriere', 'required' => true],
                        'dashboard' => ['label' => 'Tableau de bord', 'required' => false],
                        'chassis_plate' => ['label' => 'Plaque chassis', 'required' => false],
                        'registration_card' => ['label' => 'Carte grise', 'required' => false],
                        'insurance_card' => ['label' => 'Carte assurance', 'required' => false],
                        'other' => ['label' => 'Autre', 'required' => false],
                    ];
                }

                $existingPhotos = $vehicle->photos->keyBy('photo_type');
            @endphp

            <p class="text-[12px] text-slate-600 mb-1">
                @if($isMoto)
                    <span class="font-medium">Moto :</span> Photo arriere et carte grise obligatoires.
                @else
                    <span class="font-medium">Auto :</span> Photos avant, laterale et arriere obligatoires.
                @endif
            </p>
            <p class="text-[11px] text-slate-400 mb-3">
                Le permis conducteur se gere dans la section Conducteurs ci-dessus.
            </p>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach($photoTypes as $type => $info)
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1.5">
                        {{ $info['label'] }}
                        @if($info['required'])
                            <span class="text-red-500">*</span>
                        @endif
                    </label>

                    {{-- Photo existante --}}
                    @if(isset($existingPhotos[$type]))
                        <div class="mb-1.5 relative">
                            <img src="{{ Storage::url($existingPhotos[$type]->file_path) }}" alt="{{ $info['label'] }}" class="w-full h-16 object-cover border border-slate-200">
                            <span class="absolute top-1 right-1 bg-emerald-500 text-white text-[9px] px-1.5 py-0.5 font-medium">OK</span>
                        </div>
                    @endif

                    {{-- Preview pour nouvelle photo --}}
                    <div id="preview-{{ $type }}" class="mb-1.5 hidden">
                        <img id="preview-img-{{ $type }}" src="" alt="Preview" class="w-full h-16 object-cover border-2 border-[#2DB56B]">
                        <p class="text-[10px] text-[#2DB56B] font-medium mt-0.5">Nouvelle photo selectionnee</p>
                    </div>

                    {{-- Input file --}}
                    <label class="flex items-center gap-1.5 px-3 py-2 border border-dashed border-slate-300 cursor-pointer hover:border-[#2DB56B] hover:bg-slate-50 transition">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        <span class="text-[11px] text-slate-500" id="label-{{ $type }}">
                            {{ isset($existingPhotos[$type]) ? 'Remplacer' : 'Choisir un fichier' }}
                        </span>
                        <input type="file" name="photos[{{ $type }}]" accept="image/jpeg,image/png,image/webp" class="hidden"
                               onchange="previewPhoto(this, '{{ $type }}')">
                    </label>
                </div>
                @endforeach
            </div>

            @error('photos.*') <p class="text-red-500 text-[11px] mt-2">{{ $message }}</p> @enderror
            <p class="text-[11px] text-slate-400 mt-2">Formats : JPG, PNG, WEBP. Max 5 Mo par photo.</p>
        </div>

        <script>
        async function compressImage(file, maxSize, quality) {
            maxSize = maxSize || 1920;
            quality = quality || 0.8;
            const img = await new Promise(function(resolve, reject) {
                const i = new Image();
                i.onload = function() { resolve(i); };
                i.onerror = reject;
                i.src = URL.createObjectURL(file);
            });
            let w = img.width, h = img.height;
            if (w > maxSize || h > maxSize) {
                if (w > h) { h = Math.round(h * maxSize / w); w = maxSize; }
                else { w = Math.round(w * maxSize / h); h = maxSize; }
            }
            const canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h;
            canvas.getContext('2d').drawImage(img, 0, 0, w, h);
            return new Promise(function(resolve) {
                canvas.toBlob(function(blob) {
                    resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg', lastModified: Date.now() }));
                }, 'image/jpeg', quality);
            });
        }

        async function previewPhoto(input, type) {
            if (!input.files || !input.files[0]) return;
            const previewDiv = document.getElementById('preview-' + type);
            const previewImg = document.getElementById('preview-img-' + type);
            const label = document.getElementById('label-' + type);
            const original = input.files[0];

            // Compression si fichier > 400KB et c'est une image
            let file = original;
            if (original.size > 400 * 1024 && original.type.indexOf('image/') === 0) {
                label.textContent = 'Compression...';
                try {
                    file = await compressImage(original, 1920, 0.8);
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                } catch (e) {
                    console.warn('Compression failed:', e);
                    file = original;
                }
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewDiv.classList.remove('hidden');
                const sizeKB = Math.round(file.size / 1024);
                const origKB = Math.round(original.size / 1024);
                label.textContent = file.name + ' (' + sizeKB + ' Ko' + (sizeKB < origKB ? ' / ' + origKB + ' Ko initial' : '') + ')';
            };
            reader.readAsDataURL(file);
        }

        // previewDriverLicense is now handled by Alpine.js inline
        </script>

        {{-- Submit --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('vehicles.show', $vehicle) }}" class="px-5 py-2 text-[13px] font-medium text-slate-600 bg-white border border-slate-200 rounded-full hover:bg-slate-50 transition">Annuler</a>
            <button type="submit" class="px-5 py-2 text-[13px] font-medium text-white bg-[#2DB56B] hover:bg-[#2AAE64] rounded-full transition">Enregistrer les modifications</button>
        </div>
    </form>
</div>
@endsection
