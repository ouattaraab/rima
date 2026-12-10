@extends('layouts.app')

@section('title', 'Nouvelle version de grille')
@section('header', 'Nouvelle version de grille')

@section('content')
<div>
    <x-page-header title="Nouvelle version de grille"
                   description="Créez une nouvelle version pour y ajouter ou substituer des modèles de référence."
                   :back="route('f41.index')" />

    <div class="mx-auto max-w-4xl">
        <form method="POST" action="{{ route('f41.store') }}" class="space-y-0">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Nommage de la version (ex. v2026.1) et date d'effet.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Version <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="version" value="{{ old('version') }}" required placeholder="ex: v2026.1"
                               class="filter-input w-full text-[13px] font-mono {{ $errors->has('version') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('version')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Date d'effet</label>
                        <input type="date" name="effective_from" value="{{ old('effective_from') }}"
                               class="filter-input w-full text-[13px]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Notes</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Information libre sur cette version.</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f41.index')">Annuler</x-btn>
                <x-btn type="submit">Créer la grille</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
