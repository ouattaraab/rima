{{--
    Formulaire partage ajout / edition d'une ligne de programme.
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

@if ($errors->any())
    <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="space-y-0">
    @csrf
    @if ($method === 'PUT') @method('PUT') @endif

    {{-- Identification --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
        <div>
            <p class="text-[13px] font-semibold text-slate-900">Identification du vehicule</p>
            <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code equipement, nature, categorie, type de contrat.</p>
        </div>
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="equipment_code" label="Code equipement"
                     :value="old('equipment_code', $line?->equipment_code)"
                     pattern="^\d{2}[A-Z]{3}[A-Z]\d{2}(-\d{4})?$"
                     title="Format attendu : AASUDAnn (ex 26SUDA01). Pour une moto, ajoutez le sous-numero -0001 (ex 26SUDA01-0001). Laisser vide pour un code provisoire (RG-F01-12)."
                     oninvalid="this.setCustomValidity('Format attendu : AASUDAnn (ex 26SUDA01). Pour une moto, ajoutez le sous-numero -0001 (ex 26SUDA01-0001).')"
                     oninput="this.setCustomValidity('')"
                     help="Format : AASUDAnn (ex 26SUDA01), moto sous-numero -0001 (CT-F01-02). Laisser vide pour code provisoire (RG-F01-12)." />
            <x-input name="dbcg_immo_code" label="Code immo DBCG"
                     :value="old('dbcg_immo_code', $line?->dbcg_immo_code)"
                     pattern="^(101|102|111|112)\d{4,6}$"
                     title="Format attendu : prefixe 101, 102, 111 ou 112, suivi de 4 a 6 chiffres (ex 1025645)."
                     oninvalid="this.setCustomValidity('Format attendu : prefixe 101, 102, 111 ou 112, suivi de 4 a 6 chiffres (ex 1025645).')"
                     oninput="this.setCustomValidity('')"
                     help="Prefixe 101/102/111/112 + n ordre (ex 1025645). Renseigne a la livraison." />
            <x-select name="nature" label="Nature" :value="old('nature', $line?->nature ?? 'Vehicule')" required
                      :options="['Vehicule' => 'Vehicule', 'Moto' => 'Moto']" />
            <x-input name="category_code" label="Categorie"
                     :value="old('category_code', $line?->category_code)" required
                     help="Grille VEH-02 : berline, pick-up, SUV, utilitaire, moto." />
            <x-select name="contract_type" label="Type de contrat"
                      :value="old('contract_type', $line?->contract_type ?? 'Flotte')" required
                      :options="['Flotte' => 'Flotte', 'Contrat' => 'Contrat']"
                      help="CDC p.19 : Flotte ou Contrat (SC = Sous Contrat)." />
            <x-select name="need_type" label="Type de besoin"
                      :value="old('need_type', $line?->need_type ?? 'extension')" required
                      :options="['renouvellement' => 'Renouvellement', 'extension' => 'Extension']"
                      help="CDC p.19 : renouvellement ou extension." />
        </div>
    </div>

    {{-- Affectation --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
        <div>
            <p class="text-[13px] font-semibold text-slate-900">Affectation</p>
            <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Direction / structure, centre d'imputation, beneficiaire.</p>
        </div>
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="structure_code" label="Direction / Structure d'affectation"
                     :value="old('structure_code', $line?->structure_code)" required
                     help="Grille ORG-01." />
            <x-input name="ci" label="Centre d'imputation (CI)"
                     :value="old('ci', $line?->ci)" required maxlength="10"
                     pattern="^[A-Za-z0-9_-]+$"
                     help="Code analytique du CI (10 caracteres max, alphanumerique)." />

            {{-- Beneficiaire : Matricule XOR Pool (RG-F01-11, CDC p.19) --}}
            <div class="sm:col-span-2 border border-slate-200 rounded-lg p-4 bg-slate-50/30">
                <p class="text-[12px] font-semibold text-slate-700 mb-3">Beneficiaire (RG-F01-11 : Matricule <em>ou</em> Pool)</p>
                <div class="flex items-center gap-6 mb-3 text-[13px]">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="beneficiary_mode" value="matricule"
                               {{ $beneficiaryMode === 'matricule' ? 'checked' : '' }}
                               onclick="document.getElementById('beneficiary_pool_hidden').value='0'; document.getElementById('beneficiary_matricule_field').disabled=false; document.getElementById('beneficiary_matricule_field').focus();">
                        <span class="text-slate-700">Matricule RH</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="beneficiary_mode" value="pool"
                               {{ $beneficiaryMode === 'pool' ? 'checked' : '' }}
                               onclick="document.getElementById('beneficiary_pool_hidden').value='1'; document.getElementById('beneficiary_matricule_field').value=''; document.getElementById('beneficiary_matricule_field').disabled=true;">
                        <span class="text-slate-700">Pool (mutualise)</span>
                    </label>
                </div>
                <input type="hidden" name="beneficiary_pool" id="beneficiary_pool_hidden" value="{{ $poolSelected ? '1' : '0' }}">
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Matricule beneficiaire</label>
                <input type="text" name="beneficiary_matricule" id="beneficiary_matricule_field"
                       value="{{ $matriculeValue }}"
                       {{ $poolSelected ? 'disabled' : '' }} maxlength="10"
                       class="w-full border border-slate-300 rounded-md px-3 py-2 text-[13px] text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#2DB56B]/30 focus:border-[#2DB56B] disabled:bg-slate-100 disabled:text-slate-400">
                <p class="text-[11px] text-slate-400 mt-1">Matricule RH (10 caracteres max) - controle contre annuaire si TODO F43.</p>
            </div>
        </div>
    </div>

    {{-- Budget --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
        <div>
            <p class="text-[13px] font-semibold text-slate-900">Budget &amp; livraison</p>
            <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Enveloppe calculee automatiquement = qte x PU (RG-F01-05).</p>
        </div>
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="quantity" label="Quantite" type="number"
                     :value="old('quantity', $line?->quantity ?? 1)" min="1" max="1" required
                     help="Toujours 1 (RG-F01-03)." />
            <x-input name="unit_budget" label="Budget unitaire (FCFA)" type="number" step="0.01"
                     :value="old('unit_budget', $line?->unit_budget)" required />
            <x-input name="desired_delivery_date" label="Date de livraison souhaitee" type="date"
                     :value="old('desired_delivery_date', optional($line?->desired_delivery_date)->format('Y-m-d'))" required
                     help="Doit etre dans le trimestre declare et dans l'exercice {{ $program->exercise_year }} (CT-F01-04)." />
            <x-select name="quarter" label="Trimestre"
                      :value="old('quarter', $line?->quarter ?? 1)" required
                      :options="[1 => 'Q1 (Jan-Mar)', 2 => 'Q2 (Avr-Juin)', 3 => 'Q3 (Juil-Sep)', 4 => 'Q4 (Oct-Dec)']" />
            <x-input name="budgeted_model_code" label="Modele budgete (F41)"
                     :value="old('budgeted_model_code', $line?->budgeted_model_code)"
                     help="Code modele actif de la grille F41." />
            <x-select name="prevision_financing" label="Mode de financement previsionnel"
                      :value="old('prevision_financing', $line?->prevision_financing)"
                      :options="['' => '-- optionnel --', 'credit_bail' => 'Credit-bail', 'funds_own' => 'Fonds propres']" />
        </div>
    </div>

    {{-- Renouvellement --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
        <div>
            <p class="text-[13px] font-semibold text-slate-900">Vehicule remplace</p>
            <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Obligatoire si type de besoin = Renouvellement (CT-F01-05).</p>
        </div>
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="replaced_vehicle_chassis" label="Chassis du vehicule remplace" :value="$replacedChassis" />
            <div></div>
            <x-checkbox name="anomaly_documented" label="Derogation documentee (si pas de vehicule remplace)"
                        :checked="old('anomaly_documented', $line?->anomaly_documented)" help="RG-F02-07." />
            <div class="sm:col-span-2">
                <x-textarea name="anomaly_documentation_note" label="Note de derogation"
                            :value="old('anomaly_documentation_note', $line?->anomaly_documentation_note)" rows="2" />
            </div>
        </div>
    </div>

    {{-- Observations --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
        <div>
            <p class="text-[13px] font-semibold text-slate-900">Observations</p>
        </div>
        <div class="lg:col-span-2">
            <x-textarea name="observations" label="Observations" :value="old('observations', $line?->observations)" rows="3" />
        </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-6">
        <x-btn variant="secondary" :href="route('f01.show', $program)">Annuler</x-btn>
        <x-btn type="submit">{{ $line ? 'Enregistrer' : 'Ajouter la ligne' }}</x-btn>
    </div>
</form>
