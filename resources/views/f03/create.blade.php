@extends('layouts.app')

@section('title', 'Nouvelle demande hors budget')
@section('header', 'Nouvelle demande hors budget')

@php
    use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
    use App\Domain\Incorporation\Models\OutOfBudgetRequest;

    // Map nature+motif -> types de pieces requis (RG-F03-03 / CT-F03-01).
    $requiredMap = [];
    foreach (array_keys(OutOfBudgetRequest::NATURES) as $natureKey) {
        foreach (array_keys(OutOfBudgetRequest::MOTIFS) as $motifKey) {
            $requiredMap[$natureKey . '|' . $motifKey] = OutOfBudgetRequest::requiredAttachmentTypes($natureKey, $motifKey);
        }
    }
    $attachmentLabels = OutOfBudgetAttachment::ATTACHMENT_TYPES;

    // En-service vehicles for the "vehicule a remplacer" select.
    $inServiceVehicles = \App\Domain\Vehicle\Models\Vehicle::query()
        ->where('status', \App\Domain\Vehicle\Models\Vehicle::STATUS_IN_SERVICE)
        ->orderBy('registration_number')
        ->limit(500)
        ->get(['id', 'registration_number', 'brand', 'model']);
@endphp

@section('content')
<x-page-header title="Nouvelle demande hors budget" description="Justification obligatoire (RG-F03-02). Pièces obligatoires selon nature et motif (RG-F03-03 / CT-F03-01)." :back="route('f03.index')" />

<div class="mx-auto max-w-4xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Validation impossible">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </x-alert>
        </div>
    @endif

    @if (session('duplicate_warning'))
        @php $dup = session('duplicate_warning'); @endphp
        <div class="mb-4">
            <x-alert type="warning" title="Doublon potentiel détecté (CT-F03-05)">
                Une demande existe déjà pour ce bénéficiaire et cette nature :
                <strong>{{ $dup['request_number'] ?? '-' }}</strong>
                ({{ OutOfBudgetRequest::NATURES[$dup['nature'] ?? ''] ?? ($dup['nature'] ?? '-') }} — motif
                {{ OutOfBudgetRequest::MOTIFS[$dup['motif'] ?? ''] ?? ($dup['motif'] ?? '-') }}).
                Cochez la case ci-dessous pour confirmer et soumettre quand même.
            </x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('f03.store') }}" enctype="multipart/form-data" class="space-y-0"
          x-data='{
              needType: @json(old("need_type", "")),
              motif: @json(old("motif", "")),
              pool: {{ old("beneficiary_pool") ? "true" : "false" }},
              requiredMap: @json($requiredMap),
              labels: @json($attachmentLabels),
              get requiredAttachments() {
                  if (!this.needType || !this.motif) return [];
                  return this.requiredMap[this.needType + "|" + this.motif] || [];
              }
          }'>
        @csrf

        @if (session('duplicate_warning'))
            <div class="mb-4 p-4 border border-amber-300 bg-amber-50/60">
                <label class="flex items-start gap-3 text-[13px] text-amber-900 cursor-pointer">
                    <input type="checkbox" name="confirmed_duplicate" value="1" required class="mt-1">
                    <span>Je confirme la création de cette demande malgré le doublon potentiel (CT-F03-05).</span>
                </label>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Type & motif</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Nature du besoin et motif CDC (RG-F03-02).</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="need_type" label="Nature du besoin" placeholder="— Choisir —" required x-model="needType">
                    @foreach (OutOfBudgetRequest::NATURES as $key => $label)
                        <option value="{{ $key }}" @selected(old('need_type') === $key)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select name="motif" label="Motif" placeholder="— Choisir —" required x-model="motif">
                    @foreach (OutOfBudgetRequest::MOTIFS as $key => $label)
                        <option value="{{ $key }}" @selected(old('motif') === $key)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-textarea name="detailed_justification" label="Justification détaillée (min. 30 car.)" rows="4" required :value="old('detailed_justification')" class="sm:col-span-2" />
            </div>
        </div>

        <div class="sm:col-span-2 py-4" x-show="requiredAttachments.length > 0" x-transition x-cloak>
            <x-alert type="info" title="Pièces obligatoires attendues (CT-F03-01)">
                <ul class="list-disc list-inside space-y-0.5">
                    <template x-for="t in requiredAttachments" :key="t">
                        <li x-text="labels[t] || t"></li>
                    </template>
                </ul>
            </x-alert>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Identité du besoin</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Direction, nature, catégorie et bénéficiaire.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input name="requesting_direction" label="Direction demandeuse" required maxlength="50" :value="old('requesting_direction')" />
                <x-select name="nature" label="Nature" placeholder="—" required>
                    <option value="Vehicule" @selected(old('nature') === 'Vehicule')>Véhicule</option>
                    <option value="Moto" @selected(old('nature') === 'Moto')>Moto</option>
                </x-select>
                <x-input name="category_code" label="Catégorie" required maxlength="50" :value="old('category_code')" />
                <x-checkbox name="beneficiary_pool" value="1" label="Véhicule de pool (pas de bénéficiaire nominatif)" x-model="pool" class="sm:col-span-3" />
                <x-input name="beneficiary_matricule" label="Matricule bénéficiaire" maxlength="10" :value="old('beneficiary_matricule')" x-bind:disabled="pool" class="sm:col-span-3" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Volume & délai</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Quantité, budget unitaire et date souhaitée.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input name="quantity" label="Quantité" type="number" required min="1" :value="old('quantity', 1)" />
                <x-input name="unit_estimate" label="Budget unitaire (FCFA)" type="number" required min="0.01" step="0.01" :value="old('unit_estimate')" />
                <x-input name="desired_delivery_date" label="Date souhaitée" type="date" required :value="old('desired_delivery_date')" />
                <div class="sm:col-span-3" x-show="needType === 'renouvellement_anticipe'" x-transition x-cloak>
                    <x-select name="replaced_vehicle_id" label="Véhicule à remplacer" placeholder="— Choisir un véhicule En service —">
                        @foreach ($inServiceVehicles as $v)
                            <option value="{{ $v->id }}" @selected(old('replaced_vehicle_id') === $v->id)>
                                {{ $v->registration_number ?: '(sans plaque)' }} — {{ $v->brand }} {{ $v->model }}
                            </option>
                        @endforeach
                    </x-select>
                    <p class="text-[11px] text-slate-500 mt-1">Obligatoire pour un renouvellement anticipé (CT-F03-03).</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Pièces jointes <span class="text-rose-500">*</span></p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Au moins une pièce (demande signée). PDF, JPG, PNG, DOC — max 10 Mo.</p>
            </div>
            <div class="lg:col-span-2">
                <div x-data="{ items: [{}] }">
                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="flex gap-2 mb-2">
                            <select :name="'attachments['+idx+'][type]'" class="filter-input text-[13px]">
                                @foreach ($attachmentLabels as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="file" :name="'attachments['+idx+'][file]'"
                                   class="flex-1 text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[12px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                            <button type="button" @click="items.splice(idx, 1)" x-show="items.length > 1" class="text-rose-500 hover:text-rose-700 text-lg">×</button>
                        </div>
                    </template>
                    <button type="button" @click="items.push({})" class="text-[12px] text-[#2DB56B] hover:text-[#009845] underline mt-2">+ Ajouter une pièce</button>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f03.index')">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Créer la demande</x-btn>
        </div>
    </form>
</div>
@endsection
