@extends('layouts.app')

@section('title', 'Modifier ' . $model->code)
@section('header', 'Modifier modèle ' . $model->code)

@section('content')
<div>
    <x-page-header :title="'Modifier ' . $model->code"
                   :description="$model->brand . ' ' . $model->model"
                   :back="route('f41.models.show', [$grid, $model])" />

    <div class="mx-auto max-w-4xl">
        <div class="mb-6 px-4 py-3 bg-amber-50/50 border-l-4 border-amber-500 text-[12px] text-amber-800 flex items-start gap-2">
            <x-icon name="information-circle" class="text-amber-600 mt-0.5 shrink-0" />
            <div>
                <strong>RG-F41-11 :</strong> toute modification est historisée. Le code ne peut pas être modifié.
            </div>
        </div>

        <form method="POST" action="{{ route('f41.models.update', [$grid, $model]) }}" class="space-y-0">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Le code est figé.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Code</label>
                        <input type="text" value="{{ $model->code }}" disabled
                               class="filter-input w-full text-[13px] font-mono bg-slate-100 text-slate-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Nature</label>
                        <select name="nature"
                                class="filter-input w-full text-[13px]">
                            <option value="Vehicule" @selected($model->nature==='Vehicule')>Véhicule</option>
                            <option value="Moto" @selected($model->nature==='Moto')>Moto</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Catégorie</label>
                        <input type="text" name="category_code" value="{{ old('category_code', $model->category_code) }}"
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
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Spécifications constructeur.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Marque</label>
                        <input type="text" name="brand" value="{{ old('brand', $model->brand) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Modèle</label>
                        <input type="text" name="model" value="{{ old('model', $model->model) }}"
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
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Mise à jour des conditions commerciales.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Prix référence</label>
                        <input type="number" step="0.01" name="reference_price" value="{{ old('reference_price', $model->reference_price) }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date du prix</label>
                        <input type="date" name="price_date" value="{{ old('price_date', optional($model->price_date)->format('Y-m-d')) }}"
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
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Motif obligatoire pour l'historique.</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                        Motif de modification <span class="text-red-500">*</span>
                    </label>
                    <textarea name="motif" rows="2" required
                              class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition {{ $errors->has('motif') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-200 focus:border-[#2DB56B]' }}">{{ old('motif') }}</textarea>
                    @error('motif')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f41.models.show', [$grid, $model])">Annuler</x-btn>
                <x-btn type="submit">Enregistrer</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
