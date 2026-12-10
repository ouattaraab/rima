@extends('layouts.app')

@section('title', 'Nouvelle version — ' . $value->code)
@section('header', 'Nouvelle version de ' . $value->code)

@section('content')
<div>
    <x-page-header title="Nouvelle version"
                   :description="'Référentiel ' . $referential->code . ' · valeur ' . $value->code"
                   :back="route('f42.show', $referential)" />

    <div class="mx-auto max-w-4xl">
        <div class="mb-6 px-4 py-3 bg-amber-50/50 border-l-4 border-amber-500 text-[12px] text-amber-800 flex items-start gap-2">
            <x-icon name="information-circle" class="text-amber-600 mt-0.5 shrink-0" />
            <div>
                <strong>Règle RG-F42-03 :</strong> cette modification va créer une <strong>nouvelle version</strong> de la valeur.
                La version actuelle sera cloturée la veille de la nouvelle date d'effet.
            </div>
        </div>

        <div class="mb-6 p-4">
            <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-2">Version actuelle en vigueur</p>
            <div class="flex items-center gap-3 text-[13px]">
                <span class="font-mono font-semibold text-slate-900">{{ $value->code }}</span>
                <span class="text-slate-700">{{ $value->label }}</span>
                <span class="text-slate-400">· effet du {{ $value->effective_from?->format('d/m/Y') }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('f42.values.update', [$referential, $value]) }}" class="space-y-0">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Le code valeur est immuable (RG-F42-05).</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Code valeur</label>
                        <input type="text" value="{{ $value->code }}" disabled
                               class="filter-input w-full text-[13px] font-mono bg-slate-100 text-slate-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Nouveau libellé <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="label" value="{{ old('label', $value->label) }}" required maxlength="255"
                               class="filter-input w-full text-[13px] {{ $errors->has('label') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('label')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Contenu</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Nouveau payload JSON et portée.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Nouvelle valeur (JSON)</label>
                        <textarea name="value_json" rows="3"
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[12px] font-mono text-slate-700 placeholder:text-slate-400 transition">{{ old('value_json', $value->value_json ? json_encode($value->value_json, JSON_UNESCAPED_UNICODE) : '') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Portée (JSON)</label>
                        <textarea name="scope_json" rows="2"
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[12px] font-mono text-slate-700 placeholder:text-slate-400 transition">{{ old('scope_json', $value->scope_json ? json_encode($value->scope_json, JSON_UNESCAPED_UNICODE) : '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Prise d'effet</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Date à laquelle la nouvelle version remplace l'ancienne.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Nouvelle date d'effet <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="effective_from" value="{{ old('effective_from', now()->addDay()->toDateString()) }}" required min="{{ now()->toDateString() }}"
                               class="filter-input w-full text-[13px] {{ $errors->has('effective_from') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('effective_from')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Pièce justificative (URL)</label>
                        <input type="text" name="justificatif_path" value="{{ old('justificatif_path') }}" maxlength="500"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Traçabilité</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Motif obligatoire pour l'audit.</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                        Motif <span class="text-red-500">*</span>
                    </label>
                    <textarea name="motif" rows="2" required minlength="5" maxlength="500" placeholder="Expliquer pourquoi cette modification..."
                              class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition {{ $errors->has('motif') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-200 focus:border-[#2DB56B]' }}">{{ old('motif') }}</textarea>
                    @error('motif')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f42.show', $referential)">Annuler</x-btn>
                <x-btn type="submit">Créer la nouvelle version</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
