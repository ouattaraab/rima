@extends('layouts.app')

@section('title', 'Ajouter une valeur à ' . $referential->code)
@section('header', 'Ajouter une valeur à ' . $referential->code)

@section('content')
<div>
    <x-page-header :title="'Ajouter une valeur'"
                   :description="'Référentiel : ' . $referential->code . ' — ' . $referential->label"
                   :back="route('f42.show', $referential)" />

    <div class="mx-auto max-w-4xl">
        <div class="mb-6 px-4 py-3 bg-sky-50/50 border-l-4 border-sky-500 text-[12px] text-sky-800 flex items-start gap-2">
            <x-icon name="information-circle" class="text-sky-600 mt-0.5 shrink-0" />
            <div>
                <strong>Référentiel :</strong> {{ $referential->label }} <span class="text-sky-600">({{ $referential->family }})</span>
            </div>
        </div>

        <form method="POST" action="{{ route('f42.values.store', $referential) }}" class="space-y-0" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code et libellé de la valeur.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Code valeur <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="code" value="{{ old('code') }}" required maxlength="100"
                               class="filter-input w-full text-[13px] font-mono {{ $errors->has('code') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('code')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Libellé <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="label" value="{{ old('label') }}" required maxlength="255"
                               class="filter-input w-full text-[13px] {{ $errors->has('label') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('label')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Contenu</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Payload JSON et portée optionnelle.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Valeur (JSON)
                            <span class="normal-case font-normal text-slate-400">— ex : {"number":60,"unit":"mois"} ou "VSC" ou 60</span>
                        </label>
                        <textarea name="value_json" rows="3"
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[12px] font-mono text-slate-700 placeholder:text-slate-400 transition">{{ old('value_json') }}</textarea>
                        @error('value_json')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Portée (JSON)
                            <span class="normal-case font-normal text-slate-400">— ex : {"direction":"DBCG"} ou vide pour portée globale</span>
                        </label>
                        <textarea name="scope_json" rows="2"
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[12px] font-mono text-slate-700 placeholder:text-slate-400 transition">{{ old('scope_json') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Métadonnées (CT-F42-09 / CT-F42-10)</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Propriétaire métier + type de valeur.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Propriétaire <span class="text-red-500">*</span>
                        </label>
                        <select name="owner_metier" required class="filter-input w-full text-[13px]">
                            <option value="">— choisir —</option>
                            @foreach(['DLA','DBCG','DFC','DCGFL','DAS','ADMIN'] as $o)
                                <option value="{{ $o }}" @selected(old('owner_metier')===$o)>{{ $o }}</option>
                            @endforeach
                        </select>
                        @error('owner_metier')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Type valeur <span class="text-red-500">*</span>
                        </label>
                        <select name="value_type" required class="filter-input w-full text-[13px]">
                            @foreach(\App\Domain\Referential\Models\ReferentialValue::VALUE_TYPES as $vt)
                                <option value="{{ $vt }}" @selected(old('value_type')===$vt)>{{ $vt }}</option>
                            @endforeach
                        </select>
                        @error('value_type')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Unité</label>
                        <input type="text" name="unit" value="{{ old('unit') }}" maxlength="30" placeholder="jours, FCFA, pct…" class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Prise d'effet</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Dates d'effet (CT-F42-03/04) et pièce justificative.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Effet à partir du <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" required
                               class="filter-input w-full text-[13px] {{ $errors->has('effective_from') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('effective_from')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Effet jusqu'au</label>
                        <input type="date" name="effective_to" value="{{ old('effective_to') }}" class="filter-input w-full text-[13px]">
                        @error('effective_to')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Pièce justificative (upload)</label>
                        <input type="file" name="justificatif_file" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx" class="w-full text-[12px]">
                        <p class="text-[11px] text-slate-400 mt-1">PDF/image/Office, max 10 Mo. Facultatif.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-medium text-amber-700 uppercase tracking-wide mb-1.5">
                            Motif correction rétroactive (si date d'effet dans le passé)
                        </label>
                        <textarea name="retroactive_correction_motif" rows="2" minlength="10" maxlength="500" placeholder="Obligatoire uniquement si date d'effet antérieure à aujourd'hui (CT-F42-06)"
                                  class="w-full px-3 py-2 bg-amber-50 border-0 border-b-[1.5px] border-amber-200 focus:border-amber-500 focus:outline-none text-[12px] text-slate-700 placeholder:text-slate-400 transition">{{ old('retroactive_correction_motif') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Traçabilité</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Motif obligatoire (min. 5 caractères) pour l'audit.</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                        Motif <span class="text-red-500">*</span>
                    </label>
                    <textarea name="motif" rows="2" required minlength="5" maxlength="500"
                              class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition {{ $errors->has('motif') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-200 focus:border-[#2DB56B]' }}">{{ old('motif') }}</textarea>
                    @error('motif')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f42.show', $referential)">Annuler</x-btn>
                <x-btn type="submit">Ajouter la valeur</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
