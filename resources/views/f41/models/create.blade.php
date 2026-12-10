@extends('layouts.app')

@section('title', 'Nouveau modèle — ' . $grid->version)
@section('header', 'Nouveau modèle dans ' . $grid->version)

@section('content')
<div>
    <x-page-header title="Nouveau modèle"
                   :description="'Ajout dans la grille ' . $grid->version"
                   :back="route('f41.show', $grid)" />

    <div class="mx-auto max-w-4xl">
        <form method="POST" action="{{ route('f41.models.store', $grid) }}" class="space-y-0">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code permanent (jamais réutilisé, RG-F41-07) et classification.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Code <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="code" value="{{ old('code') }}" required
                               class="filter-input w-full text-[13px] font-mono {{ $errors->has('code') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('code')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Nature <span class="text-red-500">*</span>
                        </label>
                        <select name="nature" required
                                class="filter-input w-full text-[13px]">
                            <option value="">—</option>
                            <option value="Vehicule" @selected(old('nature')==='Vehicule')>Véhicule</option>
                            <option value="Moto" @selected(old('nature')==='Moto')>Moto</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Catégorie <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="category_code" value="{{ old('category_code') }}" required placeholder="ex: SUV, BERLINE, UTILITAIRE"
                               class="filter-input w-full text-[13px] placeholder-slate-300">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Usage</label>
                        <input type="text" name="usage" value="{{ old('usage') }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Marque et modèle</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Spécifications constructeur.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Marque <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="brand" value="{{ old('brand') }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Modèle <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="model" value="{{ old('model') }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Version</label>
                        <input type="text" name="version" value="{{ old('version') }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Prix / Garantie / Délai</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Prix HT en FCFA, garantie et délai de livraison.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Prix référence (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" name="reference_price" value="{{ old('reference_price') }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Date du prix <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="price_date" value="{{ old('price_date') }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Garantie (mois)</label>
                        <input type="number" name="warranty_duration_months" value="{{ old('warranty_duration_months') }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Garantie (km)</label>
                        <input type="number" name="warranty_km" value="{{ old('warranty_km') }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Délai livraison (semaines)</label>
                        <input type="number" name="delivery_lead_weeks" value="{{ old('delivery_lead_weeks') }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Traçabilité</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Motif libre pour la création.</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Motif / note de création</label>
                    <textarea name="motif" rows="2"
                              class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition">{{ old('motif') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f41.show', $grid)">Annuler</x-btn>
                <x-btn type="submit">Créer le modèle</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
