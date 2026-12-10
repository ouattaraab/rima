@extends('layouts.app')

@section('title', 'Crédit-bail')
@section('header', 'Financement')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header
        title="Crédit-bail — commande {{ optional($financing->order)->order_number }}"
        description="Banque : {{ optional($financing->bank)->name ?? '—' }}"
        back="{{ route('f06.show', $financing) }}" />

    @if($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f06.credit-bail.update', $financing) }}" enctype="multipart/form-data" class="space-y-0">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Étapes contractuelles</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Mail, réception, signatures SODECI et banque.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="bank_mail_sent_date" label="1. Mail envoyé banque" type="date" :value="old('bank_mail_sent_date', optional($financing->bank_mail_sent_date)?->format('Y-m-d'))" />
                <x-input name="contract_received_date" label="2. Contrat reçu" type="date" :value="old('contract_received_date', optional($financing->contract_received_date)?->format('Y-m-d'))" />
                <x-input name="contract_signed_sodeci_date" label="3. Signé SODECI" type="date" :value="old('contract_signed_sodeci_date', optional($financing->contract_signed_sodeci_date)?->format('Y-m-d'))" />
                <x-input name="contract_signed_bank_date" label="4. Signé Banque" type="date" :value="old('contract_signed_bank_date', optional($financing->contract_signed_bank_date)?->format('Y-m-d'))" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Document & références</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Contrat signé et identifiants administratifs.</p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Contrat signé (PDF)</label>
                    <input type="file" name="contract" accept=".pdf"
                           class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                    @if($financing->contract_path)<p class="mt-1 text-[12px] text-emerald-600">Fichier déjà uploadé.</p>@endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-input name="contract_number" label="5. N° contrat" :value="old('contract_number', $financing->contract_number)" />
                    <x-input name="financing_bond_number" label="6a. N° bon financement" :value="old('financing_bond_number', $financing->financing_bond_number)" />
                    <x-input name="financing_bond_date" label="6b. Date bon" type="date" :value="old('financing_bond_date', optional($financing->financing_bond_date)?->format('Y-m-d'))" />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Retrait</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Date de début, durée et montant.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input name="withdrawal_start_date" label="7a. Début retrait" type="date" :value="old('withdrawal_start_date', optional($financing->withdrawal_start_date)?->format('Y-m-d'))" />
                <x-input name="financing_duration_months" label="7b. Durée (mois)" type="number" min="1" max="120" :value="old('financing_duration_months', $financing->financing_duration_months ?? $defaultDuration)" />
                <x-input name="withdrawal_amount" label="7c. Montant retrait" type="number" step="0.01" :value="old('withdrawal_amount', $financing->withdrawal_amount)" />
            </div>
        </div>

        @if($theoreticalEndDate)
            <div class="my-6 border-l-4 border-sky-500 bg-sky-50/40 p-3 text-[13px] text-slate-700">
                <strong class="text-slate-900">Fin théorique calculée :</strong> {{ $theoreticalEndDate->format('d/m/Y') }} (RG-F06-08).
            </div>
        @endif

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f06.show', $financing) }}">Retour</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
@endsection
