@extends('layouts.app')

@section('title', 'Données financières')
@section('header', 'Données financières')

@section('content')
<div class="mx-auto max-w-5xl">
<div class="space-y-4"
     x-data="{
         mode: '{{ old('financing_mode', $vehicle->financing_mode ?? 'Direct') }}',
         contractType: '{{ $vehicle->contract_type }}',
         errors: {},
         durationWarning: '',
         init() {
             // Check initial duration compatibility on page load
             this.$nextTick(() => this.checkDurationCompat());
         },
         checkDurationCompat() {
             this.durationWarning = '';
             const start = this.$refs.withdrawal_start_date?.value;
             const end = this.$refs.withdrawal_end_date?.value;
             const duration = parseInt(this.$refs.withdrawal_duration_months?.value || 0);
             if (!start || !end || !duration) return;
             // Calculate months between start and end
             const d1 = new Date(start);
             const d2 = new Date(end);
             if (isNaN(d1.getTime()) || isNaN(d2.getTime()) || d2 < d1) return;
             const months = (d2.getFullYear() - d1.getFullYear()) * 12 + (d2.getMonth() - d1.getMonth());
             // Add 1 if end day > start day (full month)
             const adjustedMonths = d2.getDate() >= d1.getDate() ? months + 1 : months;
             if (adjustedMonths !== duration) {
                 this.durationWarning = `Durée non compatible avec la période de prélèvement (calculé : ${adjustedMonths} mois).`;
             }
         },
         validate(e) {
             this.errors = {};
             @if($showDfcSection)
             if (this.mode === 'Leasing') {
                 if (!(this.$refs.bank_name?.value || '').trim()) this.errors.bank_name = 'Le nom de la banque est obligatoire en leasing.';
                 if (!(this.$refs.contract_number?.value || '').trim()) this.errors.contract_number = 'Le numéro de contrat est obligatoire en leasing.';
             }
             @endif
             if (Object.keys(this.errors).length) { e.preventDefault(); return; }
         }
     }">

    <x-page-header title="Données financières"
                   :description="trim($vehicle->brand . ' ' . $vehicle->model) . ' · ' . ($vehicle->registration_number ?? $vehicle->temporary_registration ?? 'Sans immatriculation')"
                   :back="route('vehicles.show', $vehicle)" />

    <form method="POST" action="{{ route('vehicles.updateFinancial', $vehicle->id) }}" novalidate
          @submit="validate($event)" class="space-y-4">
        @csrf
        @method('PUT')

        {{-- Section DFC : mode de financement et leasing --}}
        @if($showDfcSection)
        <x-card title="DFC : financement" description="Code d'immobilisation et mode d'acquisition du véhicule.">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-form-field label="Code IMMO DFC (7 chiffres)" for="code_immo_dfc" :error="$errors->first('code_immo_dfc')">
                    <input type="text" name="code_immo_dfc" id="code_immo_dfc" value="{{ old('code_immo_dfc', $vehicle->code_immo_dfc) }}" placeholder="0000000"
                           maxlength="7" pattern="[0-9]{7}">
                </x-form-field>
                <x-form-field label="Mode de financement" :error="$errors->first('financing_mode')">
                    <div class="flex items-center gap-6 h-9">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="financing_mode" value="Leasing" x-model="mode" class="w-4 h-4">
                            <span class="text-[13px] text-slate-900" :class="mode === 'Leasing' && 'font-medium'">Leasing</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="financing_mode" value="Direct" x-model="mode" class="w-4 h-4">
                            <span class="text-[13px] text-slate-900" :class="mode === 'Direct' && 'font-medium'">Achat direct</span>
                        </label>
                    </div>
                </x-form-field>
            </div>
        </x-card>

        {{-- Informations leasing --}}
        <div x-show="mode === 'Leasing'" x-cloak>
            <x-card title="Informations leasing" description="Banque, numéro de contrat et période de prélèvement.">
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    <x-form-field label="Banque" for="bank_name" :required="true" :error="$errors->first('bank_name')">
                        <select name="bank_name" id="bank_name" x-ref="bank_name"
                                :class="errors.bank_name ? '!border-rose-500' : ''"
                                @change="delete errors.bank_name">
                            <option value="">Sélectionner une banque</option>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->name }}" {{ old('bank_name', $vehicle->bank_name) === $bank->name ? 'selected' : '' }}>{{ $bank->name }}</option>
                            @endforeach
                        </select>
                        <p x-show="errors.bank_name" x-text="errors.bank_name" class="mt-1 text-[12px] text-rose-700"></p>
                    </x-form-field>
                    <x-form-field label="Numéro de contrat" for="contract_number" :required="true" :error="$errors->first('contract_number')">
                        <input type="text" name="contract_number" id="contract_number" x-ref="contract_number" value="{{ old('contract_number', $vehicle->contract_number) }}" placeholder="Numéro du contrat"
                               :class="errors.contract_number ? '!border-rose-500' : ''"
                               @input="delete errors.contract_number">
                        <p x-show="errors.contract_number" x-text="errors.contract_number" class="mt-1 text-[12px] text-rose-700"></p>
                    </x-form-field>
                    <x-form-field label="Début du prélèvement" for="withdrawal_start_date" :error="$errors->first('withdrawal_start_date')">
                        <input type="date" name="withdrawal_start_date" id="withdrawal_start_date" x-ref="withdrawal_start_date"
                               value="{{ old('withdrawal_start_date', $vehicle->withdrawal_start_date?->format('Y-m-d')) }}"
                               @input="checkDurationCompat()">
                    </x-form-field>
                    <x-form-field label="Fin du prélèvement" for="withdrawal_end_date" :error="$errors->first('withdrawal_end_date')">
                        <input type="date" name="withdrawal_end_date" id="withdrawal_end_date" x-ref="withdrawal_end_date"
                               value="{{ old('withdrawal_end_date', $vehicle->withdrawal_end_date?->format('Y-m-d')) }}"
                               @input="checkDurationCompat()">
                    </x-form-field>
                    <x-form-field label="Montant du prélèvement (FCFA)" for="withdrawal_amount" :error="$errors->first('withdrawal_amount')">
                        <input type="number" name="withdrawal_amount" id="withdrawal_amount" min="0" step="0.01"
                               value="{{ old('withdrawal_amount', $vehicle->withdrawal_amount) }}" placeholder="Ex. : 150 000">
                    </x-form-field>
                    <x-form-field label="Durée du prélèvement" for="withdrawal_duration_months" :error="$errors->first('withdrawal_duration_months')">
                        <select name="withdrawal_duration_months" id="withdrawal_duration_months" x-ref="withdrawal_duration_months"
                                @change="checkDurationCompat()">
                            <option value="">Sélectionner</option>
                            @foreach([12, 24, 36, 48, 60] as $d)
                                <option value="{{ $d }}" {{ (int) old('withdrawal_duration_months', $vehicle->withdrawal_duration_months) === $d ? 'selected' : '' }}>{{ $d }} mois</option>
                            @endforeach
                        </select>
                        {{-- Avertissement non bloquant : durée et période --}}
                        <p x-show="durationWarning" x-text="durationWarning" x-cloak class="mt-1.5 text-[12px] text-amber-700 font-medium"></p>
                    </x-form-field>
                </div>
            </x-card>
        </div>
        @endif

        {{-- Section DBCG : codes et dates de contrat --}}
        @if($showDbcgSection)
        <x-card title="DBCG : immobilisation et équipement">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-form-field label="Code IMMO DBCG" for="code_immo_dbcg" help="13 caractères maximum : lettres, chiffres et tirets." :error="$errors->first('code_immo_dbcg')">
                    <input type="text" name="code_immo_dbcg" id="code_immo_dbcg" value="{{ old('code_immo_dbcg', $vehicle->code_immo_dbcg) }}" placeholder="Ex. : 22004M13-161"
                           maxlength="13" pattern="[A-Za-z0-9\-]{1,13}">
                </x-form-field>
                <x-form-field label="Code équipement" for="code_equipement" help="8 caractères maximum : lettres et chiffres." :error="$errors->first('code_equipement')">
                    <input type="text" name="code_equipement" id="code_equipement" value="{{ old('code_equipement', $vehicle->code_equipement) }}" placeholder="Ex. : AB12CD34"
                           maxlength="8" pattern="[A-Za-z0-9]{1,8}">
                </x-form-field>
            </div>
        </x-card>

        {{-- Dates du contrat (véhicules « Sous contrat » uniquement) --}}
        <div x-show="contractType === 'Sous contrat'" x-cloak>
            <x-card title="Dates du contrat" description="Début du contrat et mise à disposition du véhicule.">
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    <x-form-field label="Date de début du contrat" for="contract_start_date" :error="$errors->first('contract_start_date')">
                        <input type="date" name="contract_start_date" id="contract_start_date" value="{{ old('contract_start_date', $vehicle->contract_start_date?->format('Y-m-d')) }}">
                    </x-form-field>
                    <x-form-field label="Date de mise à disposition" for="provision_date" :error="$errors->first('provision_date')">
                        <input type="date" name="provision_date" id="provision_date" value="{{ old('provision_date', $vehicle->provision_date?->format('Y-m-d')) }}">
                    </x-form-field>
                </div>
            </x-card>
        </div>
        @endif

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('vehicles.show', $vehicle)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
