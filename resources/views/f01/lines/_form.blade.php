{{--
    Formulaire partagé ajout / édition d'une ligne de programme.
    CDC Phase 2 v1.0 p.19-23.
    Attend :
      - $program (Program)
      - $line (ProgramLine|null)
      - $action (string route url)
      - $method (string 'POST' ou 'PUT')
--}}
@php
    $line = $line ?? null;
    $replacedChassis = old('replaced_vehicle_chassis', optional(optional($line)->replacedVehicle)->chassis_number);
    $poolSelected = (bool) old('beneficiary_pool', $line?->beneficiary_pool ?? false);
    $matriculeValue = old('beneficiary_matricule', $line?->beneficiary_matricule);
    $beneficiaryMode = $poolSelected ? 'pool' : 'matricule';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($method === 'PUT') @method('PUT') @endif

    @if ($errors->any())
        <x-alert type="danger" title="Veuillez corriger les erreurs">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    <x-card title="Identification du véhicule">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="equipment_code" label="Code équipement"
                     :value="old('equipment_code', $line?->equipment_code)"
                     pattern="^\d{2}[A-Z]{3}[A-Z]\d{2}(-\d{4})?$"
                     title="Format attendu : AASUDAnn (ex 26SUDA01). Pour une moto, ajoutez le sous-numéro -0001 (ex 26SUDA01-0001). Laisser vide pour un code provisoire."
                     oninvalid="this.setCustomValidity('Format attendu : AASUDAnn (ex 26SUDA01). Pour une moto, ajoutez le sous-numéro -0001 (ex 26SUDA01-0001).')"
                     oninput="this.setCustomValidity('')"
                     help="Ex. 26SUDA01 (moto : 26SUDA01-0001). Vide = code provisoire." />
            <x-input name="dbcg_immo_code" label="Code immo DBCG"
                     :value="old('dbcg_immo_code', $line?->dbcg_immo_code)"
                     pattern="^(101|102|111|112)\d{4,6}$"
                     title="Format attendu : préfixe 101, 102, 111 ou 112, suivi de 4 à 6 chiffres (ex 1025645)."
                     oninvalid="this.setCustomValidity('Format attendu : préfixe 101, 102, 111 ou 112, suivi de 4 à 6 chiffres (ex 1025645).')"
                     oninput="this.setCustomValidity('')"
                     help="Préfixe 101, 102, 111 ou 112 (ex. 1025645). Renseigné à la livraison." />
            <x-select name="nature" label="Nature" :value="old('nature', $line?->nature ?? 'Vehicule')" required
                      :options="['Vehicule' => 'Véhicule', 'Moto' => 'Moto']" />
            <x-input name="category_code" label="Catégorie"
                     :value="old('category_code', $line?->category_code)" required
                     help="Berline, pick-up, SUV, utilitaire, moto." />
            <x-select name="contract_type" label="Type de contrat"
                      :value="old('contract_type', $line?->contract_type ?? 'Flotte')" required
                      :options="['Flotte' => 'Flotte', 'Contrat' => 'Contrat']" />
            <x-select name="need_type" label="Type de besoin"
                      :value="old('need_type', $line?->need_type ?? 'extension')" required
                      :options="['renouvellement' => 'Renouvellement', 'extension' => 'Extension']" />
        </div>
    </x-card>

    <x-card title="Affectation">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="structure_code" label="Direction / Structure d’affectation"
                     :value="old('structure_code', $line?->structure_code)" required />
            <x-input name="ci" label="Centre d’imputation (CI)"
                     :value="old('ci', $line?->ci)" required maxlength="10"
                     pattern="^[A-Za-z0-9_-]+$"
                     help="10 caractères maximum, sans espace." />

            {{-- Bénéficiaire : matricule ou pool, jamais les deux --}}
            <div>
                <div class="flex items-center justify-between gap-3 mb-1.5">
                    <label for="beneficiary_matricule_field" class="text-[13px] font-medium text-slate-700">Bénéficiaire</label>
                    <div class="flex items-center gap-4 text-[13px]">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="beneficiary_mode" value="matricule"
                                   {{ $beneficiaryMode === 'matricule' ? 'checked' : '' }}
                                   onclick="document.getElementById('beneficiary_pool_hidden').value='0'; document.getElementById('beneficiary_matricule_field').disabled=false; document.getElementById('beneficiary_matricule_field').focus();">
                            <span class="text-slate-700">Matricule</span>
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="beneficiary_mode" value="pool"
                                   {{ $beneficiaryMode === 'pool' ? 'checked' : '' }}
                                   onclick="document.getElementById('beneficiary_pool_hidden').value='1'; document.getElementById('beneficiary_matricule_field').value=''; document.getElementById('beneficiary_matricule_field').disabled=true;">
                            <span class="text-slate-700">Pool</span>
                        </label>
                    </div>
                </div>
                <input type="hidden" name="beneficiary_pool" id="beneficiary_pool_hidden" value="{{ $poolSelected ? '1' : '0' }}">
                <input type="text" name="beneficiary_matricule" id="beneficiary_matricule_field"
                       value="{{ $matriculeValue }}" placeholder="Matricule RH"
                       {{ $poolSelected ? 'disabled' : '' }} maxlength="10">
            </div>
        </div>
    </x-card>

    <x-card title="Budget et livraison" description="Enveloppe = quantité × budget unitaire.">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="quantity" label="Quantité" type="number"
                     :value="old('quantity', $line?->quantity ?? 1)" min="1" max="1" required
                     help="Toujours 1 par ligne." />
            <x-input name="unit_budget" label="Budget unitaire (FCFA)" type="number" step="0.01"
                     :value="old('unit_budget', $line?->unit_budget)" required />
            <x-input name="desired_delivery_date" label="Date de livraison souhaitée" type="date"
                     :value="old('desired_delivery_date', optional($line?->desired_delivery_date)->format('Y-m-d'))" required
                     :help="'Dans le trimestre choisi et l’exercice ' . $program->exercise_year . '.'" />
            <x-select name="quarter" label="Trimestre"
                      :value="old('quarter', $line?->quarter ?? 1)" required
                      :options="[1 => 'T1 (janv. - mars)', 2 => 'T2 (avr. - juin)', 3 => 'T3 (juil. - sept.)', 4 => 'T4 (oct. - déc.)']" />
            <x-input name="budgeted_model_code" label="Modèle budgété"
                     :value="old('budgeted_model_code', $line?->budgeted_model_code)"
                     help="Code d’un modèle actif." />
            <x-select name="prevision_financing" label="Financement prévisionnel"
                      :value="old('prevision_financing', $line?->prevision_financing)"
                      :options="['' => 'Non précisé', 'credit_bail' => 'Crédit-bail', 'funds_own' => 'Fonds propres']" />
        </div>
    </x-card>

    <x-card title="Véhicule remplacé" description="Obligatoire pour un renouvellement.">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <x-input name="replaced_vehicle_chassis" label="Châssis du véhicule remplacé" :value="$replacedChassis" />
            <x-checkbox name="anomaly_documented" label="Dérogation documentée (pas de véhicule remplacé)"
                        :checked="old('anomaly_documented', $line?->anomaly_documented)" class="self-end pb-2" />
            <x-textarea name="anomaly_documentation_note" label="Note de dérogation"
                        :value="old('anomaly_documentation_note', $line?->anomaly_documentation_note)" rows="2" class="md:col-span-2" />
        </div>
    </x-card>

    <x-card>
        <x-textarea name="observations" label="Observations" :value="old('observations', $line?->observations)" rows="2" />
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f01.show', $program)">Annuler</x-btn>
        <x-btn type="submit">{{ $line ? 'Enregistrer' : 'Ajouter la ligne' }}</x-btn>
    </div>
</form>
