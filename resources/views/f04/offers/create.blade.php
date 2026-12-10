@extends('layouts.app')

@section('title', 'Nouvelle offre comparative')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Ajouter une offre comparative" description="Saisie d'une offre reçue d'un concessionnaire pour ce sourcing." back="{{ route('f04.show', $sourcing) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('f04.offers.store', $sourcing) }}" enctype="multipart/form-data" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Concessionnaire & véhicule</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Identification du fournisseur et du modèle proposé.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="dealer_name" label="Concessionnaire" required :value="old('dealer_name')" />
                <x-select name="model_code" label="Modèle (grille active)" placeholder="— Sélectionner —" required>
                    @foreach ($gridModels as $m)
                        <option value="{{ $m->code }}" @selected(old('model_code') === $m->code)>
                            {{ $m->code }} — {{ $m->brand }} {{ $m->model }}
                        </option>
                    @endforeach
                </x-select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Prix & livraison</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Montants hors taxes et toutes taxes, délai annoncé, garanties.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="price_ht" label="Prix HT (FCFA)" type="number" required min="1" step="0.01" :value="old('price_ht')" />
                <x-input name="price_ttc" label="Prix TTC (FCFA)" type="number" min="0" step="0.01" :value="old('price_ttc')" />
                <x-input name="delivery_lead_weeks" label="Délai livraison (semaines)" type="number" min="0" :value="old('delivery_lead_weeks')" />
                <x-input name="warranty_duration_months" label="Garantie (mois)" type="number" min="0" :value="old('warranty_duration_months')" />
                <x-input name="warranty_km" label="Garantie (km)" type="number" min="0" :value="old('warranty_km')" class="sm:col-span-2" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Pièces jointes</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Au moins une pièce requise (RG-F04-04).</p>
            </div>
            <div class="lg:col-span-2 space-y-3">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Offre commerciale</label>
                    <input type="file" name="offer_path" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Pro forma</label>
                    <input type="file" name="pro_forma_path" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Fiche technique</label>
                    <input type="file" name="technical_sheet_path" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Commentaires</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Observations libres sur cette offre.</p>
            </div>
            <div class="lg:col-span-2">
                <x-textarea name="comments" rows="3" :value="old('comments')" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f04.show', $sourcing) }}">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Enregistrer l'offre</x-btn>
        </div>
    </form>
</div>
@endsection
