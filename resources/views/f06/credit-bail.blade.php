@extends('layouts.app')

@section('title', 'Crédit-bail')
@section('header', 'Financement')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header
        :title="'Crédit-bail — commande ' . optional($financing->order)->order_number"
        :description="'Banque : ' . (optional($financing->bank)->name ?? '—')"
        :back="route('f06.show', $financing)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f06.credit-bail.update', $financing) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')

        @if ($theoreticalEndDate)
            <x-alert type="info">Fin théorique calculée : <strong>{{ $theoreticalEndDate->format('d/m/Y') }}</strong>.</x-alert>
        @endif

        <x-card title="Étapes contractuelles">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                <x-input name="bank_mail_sent_date" label="1. Mail envoyé à la banque" type="date" :value="old('bank_mail_sent_date', optional($financing->bank_mail_sent_date)?->format('Y-m-d'))" />
                <x-input name="contract_received_date" label="2. Contrat reçu" type="date" :value="old('contract_received_date', optional($financing->contract_received_date)?->format('Y-m-d'))" />
                <x-input name="contract_signed_sodeci_date" label="3. Signé SODECI" type="date" :value="old('contract_signed_sodeci_date', optional($financing->contract_signed_sodeci_date)?->format('Y-m-d'))" />
                <x-input name="contract_signed_bank_date" label="4. Signé banque" type="date" :value="old('contract_signed_bank_date', optional($financing->contract_signed_bank_date)?->format('Y-m-d'))" />
            </div>
        </x-card>

        <x-card title="Contrat et références">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="contract_number" label="5. N° de contrat" :value="old('contract_number', $financing->contract_number)" />
                <x-input name="financing_bond_number" label="6. N° du bon de financement" :value="old('financing_bond_number', $financing->financing_bond_number)" />
                <x-input name="financing_bond_date" label="Date du bon" type="date" :value="old('financing_bond_date', optional($financing->financing_bond_date)?->format('Y-m-d'))" />
            </div>
            <x-form-field label="Contrat signé (PDF)" for="contract" class="mt-3" :help="$financing->contract_path ? 'Un fichier est déjà enregistré.' : null">
                <input type="file" id="contract" name="contract" accept=".pdf" class="w-full text-[13px]">
            </x-form-field>
        </x-card>

        <x-card title="Retrait">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <x-input name="withdrawal_start_date" label="7. Début du retrait" type="date" :value="old('withdrawal_start_date', optional($financing->withdrawal_start_date)?->format('Y-m-d'))" />
                <x-input name="financing_duration_months" label="Durée (mois)" type="number" min="1" max="120" :value="old('financing_duration_months', $financing->financing_duration_months ?? $defaultDuration)" />
                <x-input name="withdrawal_amount" label="Montant du retrait (FCFA)" type="number" step="0.01" :value="old('withdrawal_amount', $financing->withdrawal_amount)" />
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f06.show', $financing)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
