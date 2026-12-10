@extends('layouts.app')

@section('title', 'Modifier ' . $referential->code)
@section('header', 'Modifier référentiel ' . $referential->code)

@section('content')
<div>
    <x-page-header :title="'Modifier ' . $referential->code"
                   :description="$referential->label"
                   :back="route('f42.show', $referential)" />

    <div class="mx-auto max-w-4xl">
        <div class="mb-6 px-4 py-3 bg-amber-50/50 border-l-4 border-amber-500 text-[12px] text-amber-800 flex items-start gap-2">
            <x-icon name="information-circle" class="text-amber-600 mt-0.5 shrink-0" />
            <div>
                <strong>Règle RG-F42-05 :</strong> le code et la famille ne sont pas modifiables (stabilité de l'identifiant).
                Les valeurs se modifient individuellement depuis la page de détail.
            </div>
        </div>

        <form method="POST" action="{{ route('f42.update', $referential) }}" class="space-y-0">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Identification (figée)</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Code et famille immuables.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Code</label>
                        <input type="text" value="{{ $referential->code }}" disabled
                               class="filter-input w-full text-[13px] font-mono bg-slate-100 text-slate-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Famille</label>
                        <input type="text" value="{{ $referential->family }}" disabled
                               class="filter-input w-full text-[13px] bg-slate-100 text-slate-500">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Description</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Libellé et description.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">
                            Libellé <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="label" value="{{ old('label', $referential->label) }}" required
                               class="filter-input w-full text-[13px] {{ $errors->has('label') ? 'border-b-rose-400 focus:border-b-rose-500' : '' }}">
                        @error('label')<p class="mt-1 text-[12px] text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Description</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition">{{ old('description', $referential->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Gouvernance</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Propriétaire métier et activation.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Propriétaire métier</label>
                        <select name="owner_direction"
                                class="filter-input w-full text-[13px]">
                            <option value="">—</option>
                            @foreach(['DBCG','DFC','DLA','DCGFL','DAS','DRH','PAIE','DTD'] as $d)
                                <option value="{{ $d }}" {{ old('owner_direction', $referential->owner_direction) === $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 h-10 cursor-pointer">
                            <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $referential->is_active) ? 'checked' : '' }}
                                   class="border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B]">
                            <span class="text-[13px] text-slate-700">Référentiel actif</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" :href="route('f42.show', $referential)">Annuler</x-btn>
                <x-btn type="submit">Enregistrer</x-btn>
            </div>
        </form>
    </div>
</div>
@endsection
