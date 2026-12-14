@extends('layouts.app')

@section('title', 'Données financières')
@section('header', 'Données financières')

@section('content')
<div class="mx-auto max-w-4xl"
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

    {{-- Back link --}}
    <a href="{{ route('vehicles.show', $vehicle) }}" class="inline-flex items-center gap-1.5 text-[12px] text-slate-500 underline hover:text-slate-900 transition mb-6">
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        Retour à la fiche
    </a>

    {{-- Vehicle identification bar --}}
    <div class="mb-6 flex items-center gap-3 rounded-lg bg-slate-50 border border-slate-200 px-4 py-3">
        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-slate-500">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0H21M3.375 14.25h-.375a3 3 0 0 1-3-3V7.5a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3v.75"/></svg>
        </div>
        <div>
            <p class="text-[13px] font-semibold text-slate-900">{{ $vehicle->brand }} {{ $vehicle->model }}</p>
            <p class="text-[11px] text-slate-400">{{ $vehicle->registration_number ?? $vehicle->temporary_registration ?? 'Sans immatriculation' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('vehicles.updateFinancial', $vehicle->id) }}" novalidate
          @submit="validate($event)">
        @csrf
        @method('PUT')

        {{-- ═══════════════════════════════════════════════ --}}
        {{-- SECTION DFC : Mode de financement + Leasing    --}}
        {{-- ═══════════════════════════════════════════════ --}}
        @if($showDfcSection)
        <div class="mb-2">
            @if($showDbcgSection && $showDfcSection)
            <div class="flex items-center gap-2 mb-4">
                <span class="inline-flex items-center rounded-full bg-blue-50 border border-blue-200 px-3 py-1 text-[11px] font-semibold text-blue-700 uppercase tracking-wide">
                    Section DFC
                </span>
                <div class="flex-1 border-t border-slate-200"></div>
            </div>
            @endif

            {{-- Code IMMO DFC --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Code IMMO DFC</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code d'immobilisation DFC du véhicule (7 chiffres).</p>
                </div>
                <div class="lg:col-span-2">
                    <div>
                        <label for="code_immo_dfc" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Code IMMO DFC</label>
                        <input type="text" name="code_immo_dfc" id="code_immo_dfc" value="{{ old('code_immo_dfc', $vehicle->code_immo_dfc) }}" placeholder="Ex: 22004M13-161"
                               maxlength="13" pattern="[A-Za-z0-9\-]{1,13}"
                               class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 placeholder-slate-300 transition sm:max-w-[250px]">
                        @error('code_immo_dfc')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Mode de financement --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Mode de financement</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Définit comment le véhicule a été acquis par la SODECI.</p>
                </div>
                <div class="lg:col-span-2">
                    <div class="flex items-center gap-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="financing_mode" value="Leasing" x-model="mode"
                                   class="w-4 h-4 border-slate-300 text-slate-900 focus:ring-0 focus:ring-offset-0">
                            <span class="text-[13px] text-slate-900" :class="mode === 'Leasing' && 'font-medium'">Leasing</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="financing_mode" value="Direct" x-model="mode"
                                   class="w-4 h-4 border-slate-300 text-slate-900 focus:ring-0 focus:ring-offset-0">
                            <span class="text-[13px] text-slate-900" :class="mode === 'Direct' && 'font-medium'">Achat direct</span>
                        </label>
                    </div>
                    @error('financing_mode')
                        <p class="text-[12px] text-red-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Informations leasing --}}
            <div x-show="mode === 'Leasing'" x-collapse x-cloak>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                    <div>
                        <p class="text-[13px] font-semibold text-slate-900">Informations leasing</p>
                        <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Banque, numéro de contrat et période de prélèvement du leasing.</p>
                    </div>
                    <div class="lg:col-span-2 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="bank_name" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Banque <span class="text-red-500">*</span></label>
                                <select name="bank_name" id="bank_name" x-ref="bank_name"
                                        class="w-full h-10 px-3 border focus:outline-none focus:ring-0 text-[13px] text-slate-900 transition"
                                        :class="errors.bank_name ? 'border-red-400 focus:border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'"
                                        @change="delete errors.bank_name">
                                    <option value="">-- Sélectionner une banque --</option>
                                    @foreach($banks as $bank)
                                        <option value="{{ $bank->name }}" {{ old('bank_name', $vehicle->bank_name) === $bank->name ? 'selected' : '' }}>{{ $bank->name }}</option>
                                    @endforeach
                                </select>
                                <p x-show="errors.bank_name" x-text="errors.bank_name" class="mt-1 text-[12px] text-red-500"></p>
                                @error('bank_name')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="contract_number" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Numéro de contrat <span class="text-red-500">*</span></label>
                                <input type="text" name="contract_number" id="contract_number" x-ref="contract_number" value="{{ old('contract_number', $vehicle->contract_number) }}" placeholder="Numéro du contrat"
                                       class="w-full h-10 px-3 border focus:outline-none focus:ring-0 text-[13px] text-slate-900 placeholder-slate-300 transition"
                                       :class="errors.contract_number ? 'border-red-400 focus:border-red-400' : 'border-slate-200 focus:border-[#2DB56B]'"
                                       @input="delete errors.contract_number">
                                <p x-show="errors.contract_number" x-text="errors.contract_number" class="mt-1 text-[12px] text-red-500"></p>
                                @error('contract_number')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="withdrawal_start_date" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date début prélèvement</label>
                                <input type="date" name="withdrawal_start_date" id="withdrawal_start_date"
                                       x-ref="withdrawal_start_date"
                                       value="{{ old('withdrawal_start_date', $vehicle->withdrawal_start_date?->format('Y-m-d')) }}"
                                       @input="checkDurationCompat()"
                                       class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 transition">
                                @error('withdrawal_start_date')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="withdrawal_end_date" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date fin prélèvement</label>
                                <input type="date" name="withdrawal_end_date" id="withdrawal_end_date"
                                       x-ref="withdrawal_end_date"
                                       value="{{ old('withdrawal_end_date', $vehicle->withdrawal_end_date?->format('Y-m-d')) }}"
                                       @input="checkDurationCompat()"
                                       class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 transition">
                                @error('withdrawal_end_date')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        {{-- Nouveaux champs : Montant + Durée du prélèvement --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="withdrawal_amount" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Montant du prélèvement (FCFA)</label>
                                <input type="number" name="withdrawal_amount" id="withdrawal_amount" min="0" step="0.01"
                                       value="{{ old('withdrawal_amount', $vehicle->withdrawal_amount) }}"
                                       placeholder="Ex : 150 000"
                                       class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 transition">
                                @error('withdrawal_amount')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="withdrawal_duration_months" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Durée du prélèvement</label>
                                <select name="withdrawal_duration_months" id="withdrawal_duration_months"
                                        x-ref="withdrawal_duration_months"
                                        @change="checkDurationCompat()"
                                        class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 transition">
                                    <option value="">-- Sélectionner --</option>
                                    @foreach([12, 24, 36, 48, 60] as $d)
                                        <option value="{{ $d }}" {{ (int) old('withdrawal_duration_months', $vehicle->withdrawal_duration_months) === $d ? 'selected' : '' }}>{{ $d }} mois</option>
                                    @endforeach
                                </select>
                                @error('withdrawal_duration_months')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                                {{-- Warning non bloquant : durée vs période --}}
                                <p x-show="durationWarning" x-text="durationWarning" x-cloak class="mt-1.5 text-[12px] text-amber-600 font-medium flex items-start gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════ --}}
        {{-- SECTION DBCG : Code équipement + Dates contrat --}}
        {{-- ═══════════════════════════════════════════════ --}}
        @if($showDbcgSection)
        <div class="mb-2">
            @if($showDbcgSection && $showDfcSection)
            <div class="flex items-center gap-2 mb-4 mt-4">
                <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-[11px] font-semibold text-amber-700 uppercase tracking-wide">
                    Section DBCG
                </span>
                <div class="flex-1 border-t border-slate-200"></div>
            </div>
            @endif

            {{-- Code IMMO DBCG --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Code IMMO DBCG</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code d'immobilisation DBCG du véhicule (max 13 caracteres : lettres, chiffres et tirets).</p>
                </div>
                <div class="lg:col-span-2">
                    <div>
                        <label for="code_immo_dbcg" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Code IMMO DBCG</label>
                        <input type="text" name="code_immo_dbcg" id="code_immo_dbcg" value="{{ old('code_immo_dbcg', $vehicle->code_immo_dbcg) }}" placeholder="Ex: 22004M13-161"
                               maxlength="13" pattern="[A-Za-z0-9\-]{1,13}"
                               class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 placeholder-slate-300 transition sm:max-w-[250px]">
                        @error('code_immo_dbcg')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Code équipement --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Code équipement</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code équipement du véhicule (4 chiffres).</p>
                </div>
                <div class="lg:col-span-2">
                    <div>
                        <label for="code_equipement" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Code équipement</label>
                        <input type="text" name="code_equipement" id="code_equipement" value="{{ old('code_equipement', $vehicle->code_equipement) }}" placeholder="Ex: AB12CD34"
                               maxlength="8" pattern="[A-Za-z0-9]{1,8}"
                               class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 placeholder-slate-300 transition sm:max-w-[200px]">
                        @error('code_equipement')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Dates du contrat (visible uniquement pour les véhicules "Sous contrat") --}}
            <div x-show="contractType === 'Sous contrat'" x-collapse x-cloak>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                    <div>
                        <p class="text-[13px] font-semibold text-slate-900">Dates du contrat</p>
                        <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Date de début du contrat et date de mise à disposition du véhicule.</p>
                    </div>
                    <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="contract_start_date" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date début contrat</label>
                            <input type="date" name="contract_start_date" id="contract_start_date" value="{{ old('contract_start_date', $vehicle->contract_start_date?->format('Y-m-d')) }}"
                                   class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 transition">
                            @error('contract_start_date')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="provision_date" class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date mise à disposition</label>
                            <input type="date" name="provision_date" id="provision_date" value="{{ old('provision_date', $vehicle->provision_date?->format('Y-m-d')) }}"
                                   class="w-full h-10 px-3 border border-slate-200 focus:outline-none focus:border-[#2DB56B] focus:ring-0 text-[13px] text-slate-900 transition">
                            @error('provision_date')<p class="mt-1 text-[12px] text-red-500">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Actions --}}
        <div class="flex items-center justify-end gap-3 pt-6">
            <a href="{{ route('vehicles.show', $vehicle) }}" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 text-[13px] font-medium h-10 px-5 hover:bg-slate-50 transition-colors">Annuler</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-full bg-[#2DB56B] hover:bg-[#2AAE64] text-white text-[13px] font-medium h-10 px-5 transition-colors">
                Enregistrer
            </button>
        </div>
    </form>
</div>
@endsection
