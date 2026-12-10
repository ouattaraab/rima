@extends('layouts.app')

@section('title', 'Substituer ' . $model->code)
@section('header', 'Substituer ' . $model->code)

@section('content')
<div>
    <x-page-header :title="'Substituer ' . $model->code"
                   description="Désactive le modèle actuel et crée un nouveau code en Draft, avec historisation du lien."
                   :back="route('f41.models.show', [$grid, $model])" />

    <div class="mx-auto max-w-4xl">
        <div class="mb-6 px-4 py-3 bg-amber-50/50 border-l-4 border-amber-500 text-[12px] text-amber-800 flex items-start gap-2">
            <x-icon name="refresh" class="text-amber-600 mt-0.5 shrink-0" />
            <div>
                Le modèle actuel sera désactivé ; un nouveau code sera créé en <strong>Draft</strong>. Le lien de substitution est historisé.
            </div>
        </div>

        <div class="mb-6 p-4 bg-slate-50/50">
            <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Modèle actuel</p>
            <div class="text-[13px]">
                <span class="font-mono font-semibold text-slate-900">{{ $model->code }}</span>
                <span class="text-slate-700">— {{ $model->brand }} {{ $model->model }}</span>
                <span class="text-slate-500">({{ number_format($model->reference_price, 0, ',', ' ') }} FCFA)</span>
            </div>
        </div>

        <form method="POST" action="{{ route('f41.models.substitute', [$grid, $model]) }}" class="space-y-0" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Nouveau modèle</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Identification du modèle de remplacement.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Nouveau code <span class="text-red-500">*</span>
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
                            <option value="Vehicule" @selected(old('nature', $model->nature)==='Vehicule')>Véhicule</option>
                            <option value="Moto" @selected(old('nature', $model->nature)==='Moto')>Moto</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Catégorie <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="category_code" value="{{ old('category_code', $model->category_code) }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Usage</label>
                        <input type="text" name="usage" value="{{ old('usage', $model->usage) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Marque et modèle</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Spécifications du remplaçant.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Marque <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="brand" value="{{ old('brand', $model->brand) }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Modèle <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="model" value="{{ old('model', $model->model) }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Version</label>
                        <input type="text" name="version" value="{{ old('version', $model->version) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Prix / Garantie / Délai</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Nouvelles conditions.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Prix référence (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.01" name="reference_price" value="{{ old('reference_price', $model->reference_price) }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Date du prix <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="price_date" value="{{ old('price_date', now()->toDateString()) }}" required
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Garantie (mois)</label>
                        <input type="number" name="warranty_duration_months" value="{{ old('warranty_duration_months', $model->warranty_duration_months) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Garantie (km)</label>
                        <input type="number" name="warranty_km" value="{{ old('warranty_km', $model->warranty_km) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Délai livraison (semaines)</label>
                        <input type="number" name="delivery_lead_weeks" value="{{ old('delivery_lead_weeks', $model->delivery_lead_weeks) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Traçabilité</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Motif + justificatifs obligatoires (RG-F41-06 / CT-F41-02).</p>
                </div>
                <div class="lg:col-span-2 space-y-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Motif de substitution <span class="text-red-500">*</span>
                        </label>
                        <textarea name="motif" rows="3" required
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition {{ $errors->has('motif') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-200 focus:border-[#2DB56B]' }}">{{ old('motif') }}</textarea>
                        @error('motif')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Justificatifs — fiche technique, offre ou pro forma <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="attachments[]" multiple required
                               accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx"
                               class="w-full text-[12px] text-slate-600 file:mr-2 file:py-1 file:px-2 file:rounded file:border file:border-slate-300 file:bg-white file:text-slate-700 hover:file:bg-slate-50">
                        <p class="mt-1 text-[11px] text-slate-500">RG-F41-06 : au moins un justificatif est obligatoire (PDF, image, Word, Excel · max 10 Mo par fichier).</p>
                        @error('attachments')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                        @error('attachments.*')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f41.models.show', [$grid, $model])">Annuler</x-btn>
                <x-btn type="submit" icon="refresh">Substituer</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
