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
<div class="mx-auto max-w-5xl">
<x-page-header title="Nouvelle demande hors budget" description="La justification et les pièces demandées selon la nature et le motif sont obligatoires." :back="route('f03.index')" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Validation impossible">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    @if (session('duplicate_warning'))
        @php $dup = session('duplicate_warning'); @endphp
        <x-alert type="warning" title="Doublon potentiel détecté">
            Une demande existe déjà pour ce bénéficiaire et cette nature :
            <strong>{{ $dup['request_number'] ?? '-' }}</strong>
            ({{ OutOfBudgetRequest::NATURES[$dup['nature'] ?? ''] ?? ($dup['nature'] ?? '-') }} — motif
            {{ OutOfBudgetRequest::MOTIFS[$dup['motif'] ?? ''] ?? ($dup['motif'] ?? '-') }}).
            Cochez la case de confirmation pour créer la demande quand même, et joignez à nouveau vos pièces.
        </x-alert>
    @endif

    <form method="POST" action="{{ route('f03.store') }}" enctype="multipart/form-data" class="space-y-4"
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
            <label class="flex items-start gap-2 text-[13px] text-slate-700 cursor-pointer">
                <input type="checkbox" name="confirmed_duplicate" value="1" required class="mt-1">
                <span>Je confirme la création de cette demande malgré le doublon potentiel.</span>
            </label>
        @endif

        <x-card title="Type et motif">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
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
                <x-textarea name="detailed_justification" label="Justification détaillée (30 caractères minimum)" rows="3" required :value="old('detailed_justification')" class="md:col-span-2" />
            </div>
        </x-card>

        <x-card title="Identité du besoin">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="requesting_direction" label="Direction demandeuse" required maxlength="50" :value="old('requesting_direction')" />
                <x-select name="nature" label="Nature" placeholder="—" required>
                    <option value="Vehicule" @selected(old('nature') === 'Vehicule')>Véhicule</option>
                    <option value="Moto" @selected(old('nature') === 'Moto')>Moto</option>
                </x-select>
                <x-input name="category_code" label="Catégorie" required maxlength="50" :value="old('category_code')" />
                <x-input name="beneficiary_matricule" label="Matricule bénéficiaire" maxlength="10" :value="old('beneficiary_matricule')" x-bind:disabled="pool" />
                <x-checkbox name="beneficiary_pool" value="1" label="Véhicule de pool (pas de bénéficiaire nominatif)" x-model="pool" class="self-end pb-2 xl:col-span-2" />
            </div>
        </x-card>

        <x-card title="Volume et délai">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="quantity" label="Quantité" type="number" required min="1" max="1" :value="old('quantity', 1)" />
                <x-input name="unit_estimate" label="Budget unitaire (FCFA)" type="number" required min="0.01" step="0.01" :value="old('unit_estimate')" />
                <x-input name="desired_delivery_date" label="Date souhaitée" type="date" required :value="old('desired_delivery_date')" />
                <div class="md:col-span-2" x-show="needType === 'renouvellement_anticipe'" x-cloak>
                    <x-select name="replaced_vehicle_id" label="Véhicule à remplacer" placeholder="— Choisir un véhicule en service —" help="Obligatoire pour un renouvellement anticipé.">
                        @foreach ($inServiceVehicles as $v)
                            <option value="{{ $v->id }}" @selected(old('replaced_vehicle_id') === $v->id)>
                                {{ $v->registration_number ?: '(sans plaque)' }} — {{ $v->brand }} {{ $v->model }}
                            </option>
                        @endforeach
                    </x-select>
                </div>
            </div>
        </x-card>

        <x-card title="Pièces jointes" description="Au moins la demande signée. PDF, JPG, PNG, DOC, 10 Mo maximum.">
            <div class="space-y-3">
                <div x-show="requiredAttachments.length > 0" x-cloak>
                    <x-alert type="info" title="Pièces obligatoires attendues">
                        <ul class="list-disc list-inside">
                            <template x-for="t in requiredAttachments" :key="t">
                                <li x-text="labels[t] || t"></li>
                            </template>
                        </ul>
                    </x-alert>
                </div>

                <div x-data="{ items: [{}] }" class="space-y-2">
                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <div class="sm:w-80">
                                <select :name="'attachments['+idx+'][type]'" aria-label="Type de pièce">
                                    @foreach ($attachmentLabels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="file" :name="'attachments['+idx+'][file]'" aria-label="Fichier"
                                   class="flex-1 min-w-0 text-[13px] text-slate-900 file:mr-3 file:py-1.5 file:px-4 file:border-0 file:text-[12px] file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                            <x-btn size="sm" variant="ghost" icon="cancel-01" @click="items.splice(idx, 1)" x-show="items.length > 1">Retirer</x-btn>
                        </div>
                    </template>
                    <x-btn size="sm" variant="secondary" icon="plus-sign" @click="items.push({})">Ajouter une pièce</x-btn>
                </div>
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.index')">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Créer la demande</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
