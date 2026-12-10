@extends('layouts.app')

@section('title', $vehicle->registration_number)

@section('header', $vehicle->registration_number)

@section('content')
@php
    $rejectionReasons = [
        'photo_issue' => 'Problème photo',
        'registration_error' => 'Erreur immatriculation',
        'data_inconsistency' => 'Incohérence données',
        'missing_information' => 'Information manquante',
        'other' => 'Autre',
    ];

    $photoTypeLabels = [
        'front' => 'Face avant',
        'rear' => 'Face arrière',
        'side' => 'Vue latérale',
        'left' => 'Côté gauche',
        'right' => 'Côté droit',
        'interior' => 'Intérieur',
        'dashboard' => 'Tableau de bord',
        'chassis' => 'Châssis',
        'driver_license' => 'Permis de conduire',
        'FRONT' => 'Face avant',
        'REAR' => 'Face arrière',
        'SIDE' => 'Vue latérale',
        'LEFT' => 'Côté gauche',
        'RIGHT' => 'Côté droit',
        'INTERIOR' => 'Intérieur',
        'DASHBOARD' => 'Tableau de bord',
        'CHASSIS' => 'Châssis',
        'DRIVER_LICENSE' => 'Permis de conduire',
    ];

    $fieldLabels = [
        'registration_number' => 'Immatriculation définitive',
        'temporary_registration' => 'Immatriculation provisoire',
        'chassis_number' => 'Numéro de châssis',
        'chassis_readable' => 'Châssis lisible',
        'brand' => 'Marque',
        'model' => 'Modèle',
        'version' => 'Version',
        'color' => 'Couleur',
        'vehicle_type' => 'Type de véhicule',
        'category' => 'Catégorie',
        'fuel_type' => 'Carburant',
        'transmission' => 'Transmission',
        'engine_displacement' => 'Cylindrée',
        'seats_count' => 'Nombre de places',
        'load_capacity' => 'Charge utile',
        'mileage' => 'Kilométrage',
        'status' => 'Statut véhicule',
        'structure_ci' => 'Structure / CI',
        'has_roll_bars' => 'Arceaux de sécurité',
        'special_equipment' => 'Équipements spéciaux',
        'commissioning_date' => 'Date mise en circulation',
        'contract_type' => 'Type de contrat',
        'is_insured' => 'Assuré',
        'insurance_company' => 'Compagnie d\'assurance',
        'policy_number' => 'Numéro de police',
        'insurance_start_date' => 'Début assurance',
        'insurance_end_date' => 'Fin assurance',
        'technical_inspection_date' => 'Date contrôle technique',
        'user_direction' => 'Direction',
        'user_matricule' => 'Matricule',
        'user_driver_license' => 'Permis de conduire',
        'form_status' => 'Statut fiche',
        'collected_at' => 'Date de collecte',
        'validated_at' => 'Date de validation',
        'validated_by' => 'Validé par',
        'rejection_reason' => 'Motif de rejet',
        'rejection_comment' => 'Commentaire de rejet',
        'code_equipement' => 'Code équipement',
        'financing_mode' => 'Mode de financement',
        'bank_name' => 'Nom de la banque',
        'contract_number' => 'Numéro de contrat',
        'contract_start_date' => 'Date début contrat',
        'provision_date' => 'Date mise à disposition',
        'withdrawal_start_date' => 'Date début prélèvement',
        'withdrawal_end_date' => 'Date fin prélèvement',
        'gps_latitude' => 'Latitude GPS',
        'gps_longitude' => 'Longitude GPS',
        'gps_precision' => 'Précision GPS',
        'modification_reason' => 'Motif de modification',
    ];

    $actionLabels = [
        'created' => 'Création de la fiche',
        'updated' => 'Mise à jour',
        'update_financial' => 'Mise à jour financière',
        'validated' => 'Validation',
        'validate_vehicle' => 'Validation',
        'rejected' => 'Rejet',
        'reject_vehicle' => 'Rejet',
        'synchronized' => 'Synchronisation',
        'synced' => 'Synchronisation',
        'deleted' => 'Suppression',
        'login' => 'Connexion',
        'logout' => 'Déconnexion',
    ];
@endphp

@php
    $etatsFiche = [
        'synchronized' => ['Synchronisée', 'info'],
        'validated' => ['Validée', 'brand'],
        'rejected' => ['Rejetée', 'danger'],
        'draft' => ['Brouillon', 'draft'],
    ];
    $statutsVehicule = [
        'En service' => ['En service', 'success'],
        'En reparation' => ['En réparation', 'warning'],
        'En sortie' => ['En sortie', 'warning'],
        'Sorti' => ['Sorti', 'neutral'],
        'Annule' => ['Annulé', 'danger'],
        'Reforme' => ['Sorti (réformé)', 'neutral'],
        'Cede' => ['Sorti (cédé)', 'neutral'],
    ];

    $canValidate = auth()->user()->hasPermissionTo('vehicle.validate') && $vehicle->form_status === 'synchronized';
    $ouiNon = fn ($v) => $v !== null ? ($v ? 'Oui' : 'Non') : null;
    $isMoto = $vehicle->vehicle_type === 'Moto';

    $sections = [
        'Identification' => [
            ['Type de véhicule', $vehicle->vehicle_type],
            ['Catégorie', $vehicle->category],
            ['Marque', $vehicle->brand],
            ['Modèle', $vehicle->model],
            ['Version', $vehicle->version],
            ['Couleur', $vehicle->color],
            ['Mise en service', $vehicle->commissioning_date?->format('d/m/Y')],
            ['Type de contrat', $vehicle->contract_type],
        ],
        'Immatriculation' => [
            ['Numéro d\'immatriculation', $vehicle->registration_number],
            ['Immatriculation provisoire', $vehicle->temporary_registration],
            ['Numéro de châssis', $vehicle->chassis_number],
            ['Châssis lisible', $ouiNon($vehicle->chassis_readable)],
        ],
        'Technique' => [
            ['Carburant', $vehicle->fuel_type],
            ['Transmission', $vehicle->transmission],
            $isMoto
                ? ['Cylindrée', $vehicle->engine_displacement ? $vehicle->engine_displacement . ' cm3' : null]
                : ['Puissance fiscale', $vehicle->fiscal_power ? $vehicle->fiscal_power . ' CV' : null],
            ['Nombre de places', $vehicle->seats_count],
            ['Charge utile', $vehicle->load_capacity ? $vehicle->load_capacity . ' kg' : null],
            ['Kilométrage', $vehicle->mileage !== null ? number_format($vehicle->mileage, 0, ',', ' ') . ' km' : null],
        ],
        'Statut et équipement' => array_values(array_filter([
            ['Statut véhicule', $statutsVehicule[$vehicle->status][0] ?? $vehicle->status],
            ['Structure / CI', $structureLabel ?? $vehicle->structure_ci],
            ['Arceaux de sécurité', $ouiNon($vehicle->has_roll_bars)],
            $vehicle->category === 'Pick-up' ? ['Type de cabine', $vehicle->cabin_type] : null,
            ['Équipement spécial', $vehicle->special_equipment],
            !$isMoto ? ['Contrôle technique', $vehicle->technical_inspection_date?->format('d/m/Y')] : null,
        ])),
        'Assurance' => [
            ['Assuré', $ouiNon($vehicle->is_insured)],
            ['Compagnie', $vehicle->insurance_company],
            ['Numéro de police', $vehicle->policy_number],
            ['Date de début', $vehicle->insurance_start_date?->format('d/m/Y')],
            ['Date de fin', $vehicle->insurance_end_date?->format('d/m/Y')],
        ],
    ];

    $financier = [
        'DFC' => [
            ['Code IMMO DFC', $vehicle->code_immo_dfc],
            ['Mode de financement', $vehicle->financing_mode],
            ['Banque', $vehicle->bank_name],
            ['Numéro de contrat', $vehicle->contract_number],
            ['Début prélèvement', $vehicle->withdrawal_start_date?->format('d/m/Y')],
            ['Fin prélèvement', $vehicle->withdrawal_end_date?->format('d/m/Y')],
            ['Montant prélèvement', $vehicle->withdrawal_amount ? number_format($vehicle->withdrawal_amount, 0, ',', ' ') . ' FCFA' : null],
            ['Durée prélèvement', $vehicle->withdrawal_duration_months ? $vehicle->withdrawal_duration_months . ' mois' : null],
        ],
        'DBCG' => [
            ['Code IMMO DBCG', $vehicle->code_immo_dbcg],
            ['Code équipement', $vehicle->code_equipement],
            ['Début contrat', $vehicle->contract_start_date?->format('d/m/Y')],
            ['Mise à disposition', $vehicle->provision_date?->format('d/m/Y')],
        ],
    ];
@endphp

<div class="space-y-4" x-data="{
    rejectErrors: {},
    validateReject(e) {
        this.rejectErrors = {};
        const reason = (this.$refs.rejection_reason?.value || '').trim();
        const comment = (this.$refs.rejection_comment?.value || '').trim();
        if (!reason) this.rejectErrors.reason = 'Le motif est obligatoire.';
        if (!comment) this.rejectErrors.comment = 'Le commentaire est obligatoire.';
        else if (comment.length < 20) this.rejectErrors.comment = 'Le commentaire doit contenir au moins 20 caractères.';
        if (Object.keys(this.rejectErrors).length) { e.preventDefault(); return; }
    },
    galleryOpen: false,
    galleryIndex: 0,
    galleryPhotos: [],
    galleryZoomed: false,
    openGallery(index) {
        this.galleryIndex = index;
        this.galleryZoomed = false;
        this.galleryOpen = true;
    },
    closeGallery() {
        this.galleryOpen = false;
        this.galleryZoomed = false;
    },
    prevPhoto() {
        this.galleryZoomed = false;
        this.galleryIndex = (this.galleryIndex - 1 + this.galleryPhotos.length) % this.galleryPhotos.length;
    },
    nextPhoto() {
        this.galleryZoomed = false;
        this.galleryIndex = (this.galleryIndex + 1) % this.galleryPhotos.length;
    },
    toggleZoom() {
        this.galleryZoomed = !this.galleryZoomed;
    }
}">

    <x-page-header :title="$vehicle->registration_number ?? 'Sans immatriculation'"
                   :description="trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '')) ?: null"
                   :back="route('vehicles.index')">
        <x-slot name="actions">
            @can('vehicle.delete')
                <x-btn variant="danger-outline" icon="delete-02" data-modal-open="delete-modal">Supprimer</x-btn>
            @endcan
            <x-btn variant="outline" icon="pdf-01" :href="route('vehicles.downloadPdf', $vehicle)">PDF</x-btn>
            @can('financial.view')
                <x-btn variant="outline" icon="money-03" :href="route('vehicles.financial', $vehicle)">Données financières</x-btn>
            @endcan
            @can('vehicle.update')
                <x-btn :variant="$canValidate ? 'secondary' : 'primary'" icon="edit-02" :href="route('vehicles.edit', $vehicle)">Modifier</x-btn>
            @endcan
            @if($canValidate)
                <x-btn variant="danger-outline" icon="cancel-circle" data-modal-open="reject-modal">Rejeter</x-btn>
                <x-btn icon="checkmark-circle-02" data-modal-open="validate-modal">Valider</x-btn>
            @endif
        </x-slot>
    </x-page-header>

    <div class="flex flex-wrap items-center gap-2">
        @if(isset($etatsFiche[$vehicle->form_status]))
            <x-badge :tone="$etatsFiche[$vehicle->form_status][1]">Fiche : {{ $etatsFiche[$vehicle->form_status][0] }}</x-badge>
        @endif
        @if($vehicle->status)
            <x-badge :tone="$statutsVehicule[$vehicle->status][1] ?? 'neutral'">{{ $statutsVehicule[$vehicle->status][0] ?? $vehicle->status }}</x-badge>
        @endif
        @if($vehicle->data_origin === 'import')
            <x-badge>Importé</x-badge>
        @endif
    </div>

    {{-- Contrôle qualité --}}
    @if($qualityData)
    @php
        $checks = $qualityData['checks'];
        $missingFields = $qualityData['missingFields'];
        $qualityPct = $qualityData['qualityPct'];
    @endphp
    <x-card title="Contrôle qualité">
        <x-slot name="actions">
            <span class="text-lg font-bold {{ $qualityPct >= 80 ? 'text-emerald-600' : ($qualityPct >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $qualityPct }}%</span>
        </x-slot>
        <div class="w-full h-1.5 rounded-full bg-white overflow-hidden mb-3">
            <div class="h-full {{ $qualityPct >= 80 ? 'bg-emerald-500' : ($qualityPct >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $qualityPct }}%"></div>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach($checks as $check)
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] {{ $check['ok'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700 font-medium' }}">
                    <x-icon :name="$check['ok'] ? 'tick-02' : 'cancel-01'" size="sm" />
                    {{ $check['label'] }}
                </span>
            @endforeach
        </div>
        @if(count($missingFields) > 0)
            <p class="text-micro font-semibold text-slate-500 mt-3 mb-1.5">Champs manquants</p>
            <div class="flex flex-wrap gap-1.5">
                @foreach($missingFields as $field)
                    <x-badge tone="danger" size="sm">{{ $fieldLabels[$field] ?? str_replace('_', ' ', $field) }}</x-badge>
                @endforeach
            </div>
        @endif
    </x-card>
    @endif

    @foreach($sections as $titre => $champs)
        <x-card :title="$titre">
            <dl class="prima-dl">
                @foreach($champs as [$label, $value])
                    <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
                @endforeach
            </dl>
        </x-card>
    @endforeach

    {{-- Conducteurs --}}
    <x-card :title="'Conducteurs' . ($driversWithLabels->count() > 0 ? ' (' . $driversWithLabels->count() . ')' : '')">
        @if($driversWithLabels->count() > 0)
            @php
                // Recherche des photos de permis (plusieurs stratégies de correspondance)
                $driverLicensePhotos = [];
                $driverLicenseByComment = [];
                $driverLicenseOrdered = [];
                if ($vehicle->photos) {
                    foreach ($vehicle->photos as $idx => $photo) {
                        if (str_starts_with($photo->photo_type ?? '', 'driver_license')) {
                            $entry = ['url' => $photo->url, 'index' => $idx];
                            $driverLicensePhotos[$photo->photo_type] = $entry;
                            if (!empty($photo->comment)) {
                                $driverLicenseByComment[trim($photo->comment)] = $entry;
                            }
                            $driverLicenseOrdered[] = $entry;
                        }
                    }
                }
            @endphp
            <div class="space-y-2">
                @foreach($driversWithLabels as $driver)
                    @php
                        $driverPhotoKey = 'driver_license_' . ($driver->id ?? '');
                        $driverPhoto = $driverLicensePhotos[$driverPhotoKey]
                            ?? ($driverLicenseByComment[trim($driver->matricule ?? '')] ?? null)
                            ?? ($driver->is_primary ? ($driverLicensePhotos['driver_license'] ?? $driverLicensePhotos['DRIVER_LICENSE'] ?? null) : null)
                            ?? ($driverLicenseOrdered[$loop->index] ?? null);
                    @endphp
                    <div class="rounded-md bg-white p-3">
                        <dl class="prima-dl">
                            <div><dt>CI / Structure</dt><dd>{{ $driver->direction_label ?? '—' }}</dd></div>
                            <div><dt>Matricule</dt><dd>{{ $driver->matricule ?? '—' }}</dd></div>
                            <div><dt>Permis de conduire</dt><dd>{{ $driver->driver_license ?? '—' }}</dd></div>
                            <div><dt>Rôle</dt><dd><x-badge :tone="$driver->is_primary ? 'brand' : 'neutral'">{{ $driver->is_primary ? 'Principal' : 'Secondaire' }}</x-badge></dd></div>
                        </dl>
                        @if($driverPhoto)
                            <div class="mt-2 flex items-center gap-2">
                                <img src="{{ $driverPhoto['url'] }}" alt="Permis" class="w-16 h-12 object-cover rounded-md cursor-pointer" @click="openGallery({{ $driverPhoto['index'] }})">
                                <x-btn size="sm" variant="ghost" icon="view" x-on:click="openGallery({{ $driverPhoto['index'] }})">Voir le permis</x-btn>
                            </div>
                        @else
                            <p class="mt-2 text-[12px] text-slate-400 italic">Aucune photo de permis</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            {{-- Anciens champs à conducteur unique --}}
            <dl class="prima-dl">
                <div><dt>CI / Structure</dt><dd>{{ $userDirectionLabel ?? $vehicle->user_direction ?? '—' }}</dd></div>
                <div><dt>Matricule</dt><dd>{{ $vehicle->user_matricule ?? '—' }}</dd></div>
                <div><dt>Permis de conduire</dt><dd>{{ $vehicle->user_driver_license ?? '—' }}</dd></div>
            </dl>
        @endif
    </x-card>

    {{-- Bénéficiaire (un seul) --}}
    @php
        $ben = $vehicle->beneficiaries->where('is_primary', true)->first() ?: $vehicle->beneficiaries->first();
    @endphp
    <x-card title="Bénéficiaire">
        @if($ben)
            <dl class="prima-dl">
                <div><dt>CI / Structure</dt><dd>{{ $structureLookup[$ben->direction] ?? $ben->direction ?? '—' }}</dd></div>
                <div><dt>Matricule</dt><dd>{{ $ben->matricule ?? '—' }}</dd></div>
                <div><dt>N° de permis</dt><dd>{{ $ben->driver_license ?: '—' }}</dd></div>
            </dl>
        @else
            <p class="text-[13px] text-slate-400 italic">Aucun bénéficiaire renseigné</p>
        @endif
    </x-card>

    <x-card title="Financier">
        @foreach($financier as $groupe => $champs)
            <p class="text-micro font-bold text-[#009845] mb-2 {{ !$loop->first ? 'mt-4' : '' }}">{{ $groupe }}</p>
            <dl class="prima-dl">
                @foreach($champs as [$label, $value])
                    <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
                @endforeach
            </dl>
        @endforeach
    </x-card>

    <x-card title="Collecte">
        <dl class="prima-dl">
            <div><dt>Agent collecteur</dt><dd>{{ $vehicle->collector?->full_name ?? '—' }}</dd></div>
            <div><dt>Date de collecte</dt><dd>{{ $vehicle->collected_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div>
                <dt>GPS</dt>
                <dd class="font-mono">
                    @if($vehicle->gps_latitude && $vehicle->gps_longitude)
                        {{ number_format($vehicle->gps_latitude, 5) }}, {{ number_format($vehicle->gps_longitude, 5) }}
                        @if($vehicle->gps_accuracy)
                            <span class="text-slate-400 text-[11px] ml-1">(±{{ round($vehicle->gps_accuracy) }}m)</span>
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Validation">
        <dl class="prima-dl">
            <div><dt>Validateur</dt><dd>{{ $vehicle->validator?->full_name ?? '—' }}</dd></div>
            <div><dt>Date de validation</dt><dd>{{ $vehicle->validated_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            <div><dt>Motif de rejet</dt><dd>{{ $vehicle->rejection_reason ? ($rejectionReasons[$vehicle->rejection_reason] ?? $vehicle->rejection_reason) : '—' }}</dd></div>
            <div class="col-span-full"><dt>Commentaire de rejet</dt><dd>{{ $vehicle->rejection_comment ?? '—' }}</dd></div>
        </dl>
    </x-card>

    {{-- Photos (hors permis de conduire) --}}
    @php
        $vehiclePhotos = $vehicle->photos ? $vehicle->photos->filter(fn($p) => !str_starts_with($p->photo_type ?? '', 'driver_license') && !str_starts_with($p->photo_type ?? '', 'DRIVER_LICENSE')) : collect();
    @endphp
    @if($vehicle->photos && $vehicle->photos->count())
        <div x-init="galleryPhotos = {{ Js::from($vehicle->photos->map(fn($p) => ['url' => $p->url, 'type' => $photoTypeLabels[$p->photo_type] ?? $p->photo_type ?? 'Photo véhicule'])->values()) }}">
            @if($vehiclePhotos->count())
                <x-card :title="'Photos (' . $vehiclePhotos->count() . ')'">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach($vehicle->photos as $index => $photo)
                            @if(!str_starts_with($photo->photo_type ?? '', 'driver_license') && !str_starts_with($photo->photo_type ?? '', 'DRIVER_LICENSE'))
                                <div class="relative overflow-hidden rounded-md bg-white cursor-pointer group"
                                     @click="openGallery({{ $index }})">
                                    <div class="aspect-square relative">
                                        <img src="{{ $photo->url }}"
                                             alt="{{ $photoTypeLabels[$photo->photo_type] ?? $photo->photo_type ?? 'Photo véhicule' }}"
                                             class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105"
                                             loading="lazy">
                                        <div class="absolute inset-0 bg-black/0 group-hover:bg-[#2AAE64]/20 transition-colors duration-200 flex items-center justify-center">
                                            <x-icon name="search-01" size="2xl" class="text-white opacity-0 group-hover:opacity-100 transition-opacity duration-200" />
                                        </div>
                                    </div>
                                    @if($photo->photo_type)
                                        <p class="px-3 py-2 text-micro text-slate-500">{{ $photoTypeLabels[$photo->photo_type] ?? $photo->photo_type }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>
    @endif

    {{-- Visionneuse de photos --}}
    <template x-teleport="body">
        <div x-show="galleryOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-black/90"
             @keydown.escape.window="closeGallery()"
             @keydown.left.window="galleryOpen && prevPhoto()"
             @keydown.right.window="galleryOpen && nextPhoto()"
             x-cloak>

            <button type="button" @click="closeGallery()" aria-label="Fermer"
                    class="absolute top-4 right-4 z-10 p-2 text-white/70 hover:text-white transition-colors cursor-pointer">
                <x-icon name="cancel-01" size="xl" />
            </button>

            <div class="absolute top-4 left-4 z-10 text-white/70 text-sm font-medium">
                <span x-text="(galleryIndex + 1) + ' / ' + galleryPhotos.length"></span>
            </div>

            <div class="absolute bottom-4 left-1/2 -translate-x-1/2 z-10">
                <span class="rounded-full inline-flex items-center px-3 py-1 bg-black/60 text-white text-[12px] uppercase tracking-wide"
                      x-text="galleryPhotos[galleryIndex]?.type"></span>
            </div>

            <button type="button" x-show="galleryPhotos.length > 1" @click.stop="prevPhoto()" aria-label="Photo précédente"
                    class="absolute left-4 top-1/2 -translate-y-1/2 z-10 p-2 rounded-full text-white/70 hover:text-white transition-colors bg-black/30 hover:bg-[#2AAE64]/50 cursor-pointer">
                <x-icon name="arrow-left-01" size="xl" />
            </button>

            <button type="button" x-show="galleryPhotos.length > 1" @click.stop="nextPhoto()" aria-label="Photo suivante"
                    class="absolute right-4 top-1/2 -translate-y-1/2 z-10 p-2 rounded-full text-white/70 hover:text-white transition-colors bg-black/30 hover:bg-[#2AAE64]/50 cursor-pointer">
                <x-icon name="arrow-right-01" size="xl" />
            </button>

            <div class="flex items-center justify-center w-full h-full p-16"
                 @click.self="closeGallery()">
                <img :src="galleryPhotos[galleryIndex]?.url"
                     :alt="galleryPhotos[galleryIndex]?.type"
                     @click.stop="toggleZoom()"
                     class="max-h-full transition-all duration-300"
                     :class="galleryZoomed ? 'max-w-none cursor-zoom-out scale-150' : 'max-w-full cursor-zoom-in'"
                     style="object-fit: contain;">
            </div>
        </div>
    </template>

    {{-- Historique --}}
    @if($vehicle->histories && $vehicle->histories->count())
        <x-card title="Historique">
            <div class="space-y-2">
                @foreach($vehicle->histories as $history)
                    @php
                        $hasChanges = !empty($history->old_values) && !empty($history->new_values) && is_array($history->old_values) && is_array($history->new_values);
                        $changedFields = $hasChanges ? array_unique(array_merge(array_keys($history->old_values), array_keys($history->new_values))) : [];
                    @endphp
                    <div class="rounded-md bg-white p-3" x-data="{ expanded: false }">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[13px] font-medium text-slate-900">{{ $history->description ?? ($actionLabels[$history->action] ?? $history->action) ?? '—' }}</p>
                            <time class="text-[11px] text-slate-400">{{ $history->created_at?->format('d/m/Y H:i') }}</time>
                        </div>
                        @if($history->user)
                            <p class="mt-0.5 text-[11px] text-slate-500">Par {{ $history->user->full_name }}</p>
                        @endif
                        @if($history->comment)
                            <p class="mt-1.5 text-[13px] italic text-slate-500">{{ $history->comment }}</p>
                        @endif

                        @if($hasChanges && count($changedFields) > 0)
                            <button type="button" @click="expanded = !expanded" class="mt-2 inline-flex items-center gap-1.5 text-[12px] font-medium text-slate-500 hover:text-slate-900 transition-colors cursor-pointer">
                                <x-icon name="arrow-right-01" size="sm" x-bind:class="expanded && 'rotate-90'" />
                                <span x-text="expanded ? 'Masquer' : '{{ count($changedFields) }} champ(s) modifié(s)'"></span>
                            </button>

                            <div x-show="expanded" x-cloak class="mt-2 overflow-x-auto">
                                <table class="prima-table w-full">
                                    <thead>
                                        <tr><th>Champ</th><th>Avant</th><th>Après</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach($changedFields as $field)
                                            @php
                                                $oldVal = $history->old_values[$field] ?? null;
                                                $newVal = $history->new_values[$field] ?? null;
                                                if (is_bool($oldVal)) $oldVal = $oldVal ? 'Oui' : 'Non';
                                                if (is_bool($newVal)) $newVal = $newVal ? 'Oui' : 'Non';
                                                if (is_null($oldVal)) $oldVal = '-';
                                                if (is_null($newVal)) $newVal = '-';
                                                if (is_array($oldVal)) $oldVal = json_encode($oldVal);
                                                if (is_array($newVal)) $newVal = json_encode($newVal);
                                                // Dates ISO avec heure vers d/m/Y H:i:s
                                                if (is_string($oldVal) && preg_match('/^\d{4}-\d{2}-\d{2}(T|\s)/', $oldVal)) {
                                                    try { $oldVal = \Carbon\Carbon::parse($oldVal)->format('d/m/Y H:i:s'); } catch (\Exception $e) {}
                                                }
                                                if (is_string($newVal) && preg_match('/^\d{4}-\d{2}-\d{2}(T|\s)/', $newVal)) {
                                                    try { $newVal = \Carbon\Carbon::parse($newVal)->format('d/m/Y H:i:s'); } catch (\Exception $e) {}
                                                }
                                                // Dates simples AAAA-MM-JJ vers d/m/Y
                                                if (is_string($oldVal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $oldVal)) {
                                                    try { $oldVal = \Carbon\Carbon::parse($oldVal)->format('d/m/Y'); } catch (\Exception $e) {}
                                                }
                                                if (is_string($newVal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $newVal)) {
                                                    try { $newVal = \Carbon\Carbon::parse($newVal)->format('d/m/Y'); } catch (\Exception $e) {}
                                                }
                                            @endphp
                                            <tr>
                                                <td class="font-medium">{{ $fieldLabels[$field] ?? str_replace('_', ' ', $field) }}</td>
                                                <td><span class="text-rose-700">{{ $oldVal }}</span></td>
                                                <td><span class="text-emerald-700">{{ $newVal }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

    @if($canValidate)
        <x-modal id="validate-modal" title="Valider le véhicule" :subtitle="$vehicle->registration_number" icon="checkmark-circle-02">
            <form id="validate-form" method="POST" action="{{ route('vehicles.validate', $vehicle) }}">
                @csrf
                <x-form-field label="Commentaire (facultatif)" for="validate_comment">
                    <textarea id="validate_comment" name="comment" rows="3" placeholder="Ajouter un commentaire…"></textarea>
                </x-form-field>
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn type="submit" form="validate-form">Confirmer la validation</x-btn>
            </x-slot>
        </x-modal>

        <x-modal id="reject-modal" title="Rejeter le véhicule" :subtitle="$vehicle->registration_number" icon="cancel-circle">
            <form id="reject-form" method="POST" action="{{ route('vehicles.reject', $vehicle) }}" novalidate @submit="validateReject($event)" class="space-y-3">
                @csrf
                <x-form-field label="Motif du rejet" for="rejection_reason" :required="true">
                    <select name="rejection_reason" id="rejection_reason" x-ref="rejection_reason"
                            :class="rejectErrors.reason ? '!border-rose-500' : ''"
                            @change="delete rejectErrors.reason">
                        <option value="">Sélectionnez un motif</option>
                        @foreach($rejectionReasons as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p x-show="rejectErrors.reason" x-text="rejectErrors.reason" class="mt-1 text-[12px] text-rose-700"></p>
                </x-form-field>
                <x-form-field label="Commentaire (20 caractères minimum)" for="reject_comment" :required="true">
                    <textarea id="reject_comment" name="rejection_comment" x-ref="rejection_comment" rows="3"
                              placeholder="Préciser le motif du rejet…"
                              :class="rejectErrors.comment ? '!border-rose-500' : ''"
                              @input="delete rejectErrors.comment"></textarea>
                    <p x-show="rejectErrors.comment" x-text="rejectErrors.comment" class="mt-1 text-[12px] text-rose-700"></p>
                    @error('rejection_comment')
                        <p class="mt-1 text-[12px] text-rose-700">{{ $message }}</p>
                    @enderror
                </x-form-field>
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn variant="danger" type="submit" form="reject-form">Confirmer le rejet</x-btn>
            </x-slot>
        </x-modal>
    @endif

    @can('vehicle.delete')
        <x-modal id="delete-modal" title="Supprimer le véhicule" :subtitle="trim($vehicle->registration_number . ' — ' . $vehicle->brand . ' ' . $vehicle->model, ' —')">
            <form id="delete-form" action="{{ route('vehicles.destroy', $vehicle) }}" method="POST" class="space-y-3">
                @csrf
                @method('DELETE')
                <x-alert type="warning" title="Suppression logique">
                    La fiche disparaît de la liste mais les données restent en base et peuvent être restaurées par un administrateur. L'opération est tracée dans les journaux.
                </x-alert>
                <x-form-field label="Motif de suppression" for="delete_reason" :required="true" help="Minimum 5 caractères. Ce motif sera enregistré dans le journal d'audit.">
                    <textarea name="delete_reason" id="delete_reason" required minlength="5" maxlength="500" rows="3"
                              placeholder="Ex. : doublon, véhicule vendu, fiche erronée…"></textarea>
                </x-form-field>
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn variant="danger" type="submit" form="delete-form">Confirmer la suppression</x-btn>
            </x-slot>
        </x-modal>
    @endcan

</div>
@endsection
