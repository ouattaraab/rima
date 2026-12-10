@extends('layouts.app')

@section('title', 'Nouveau référentiel')
@section('header', 'Nouveau référentiel')

@section('content')
<div>
    <x-page-header title="Nouveau référentiel"
                   description="Déclarez une nouvelle entrée du catalogue de référence."
                   :back="route('f42.index')" />

    <div class="mx-auto max-w-4xl">
        <form method="POST" action="{{ route('f42.store') }}" class="space-y-0">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code unique et famille à laquelle le référentiel appartient. Le code est immuable (RG-F42-05).</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Code <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="code" value="{{ old('code') }}" required placeholder="Ex: PRM-45, VEH-11"
                               class="filter-input w-full text-[13px] font-mono {{ $errors->has('code') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('code')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Famille <span class="text-red-500">*</span>
                        </label>
                        <select name="family" required
                                class="filter-input w-full text-[13px] {{ $errors->has('family') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                            @foreach($families as $f)
                                <option value="{{ $f }}" {{ old('family') === $f ? 'selected' : '' }}>{{ $f }}</option>
                            @endforeach
                        </select>
                        @error('family')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Description</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Libellé affiché dans l'interface et description métier libre.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Libellé <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="label" value="{{ old('label') }}" required
                               class="filter-input w-full text-[13px] {{ $errors->has('label') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('label')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Description</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Gouvernance</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Direction propriétaire métier et type (système ou métier).</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Propriétaire métier</label>
                        <select name="owner_direction"
                                class="filter-input w-full text-[13px]">
                            <option value="">—</option>
                            @foreach(['DBCG','DFC','DLA','DCGFL','DAS','DRH','PAIE','DTD'] as $d)
                                <option value="{{ $d }}" {{ old('owner_direction') === $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 h-10 cursor-pointer">
                            <input type="checkbox" name="is_system" id="is_system" value="1" {{ old('is_system') ? 'checked' : '' }}
                                   class="border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B]">
                            <span class="text-[13px] text-slate-700">Référentiel système (non éditable par l'admin fonctionnel)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f42.index')">Annuler</x-btn>
                <x-btn type="submit">Créer le référentiel</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
