@extends('layouts.app')

@section('title', 'Retenir une offre')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-page-header
        title="Retenir cette offre"
        description="Choix du modèle final soumis à la séance de validation DLA-DCGFL-DBCG."
        back="{{ route('f04.show', $sourcing) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <div class="p-5 mb-6 bg-slate-50/60 border border-slate-200">
        <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-[13px]">
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Modèle budgété</dt>
                <dd class="text-slate-900 font-mono">{{ $sourcing->budgeted_model_code ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Modèle proposé</dt>
                <dd class="text-slate-900 font-mono">{{ $offer->model_code }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Concessionnaire</dt>
                <dd class="text-slate-900">{{ $offer->options_json['dealer_name'] ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Prix HT</dt>
                <dd class="text-slate-900">{{ number_format((float) $offer->price_ht, 0, ',', ' ') }} FCFA</dd>
            </div>
        </dl>
    </div>

    @if ($isModelChange)
    <div class="mb-4 border-l-4 border-amber-500 bg-amber-50/40 p-3 text-[12px] text-amber-800">
        <strong>CT-F04-01</strong> — Le modèle proposé diffère du modèle budgété. Un motif codifié
        est obligatoire (RG-F04-02).
    </div>
    @endif

    <form method="POST" action="{{ route('f04.offers.retain', [$sourcing, $offer]) }}" class="space-y-5">
        @csrf

        @if ($isModelChange)
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Motif du changement (RG-F04-02) <span class="text-rose-500">*</span></label>
                <select name="change_motif_code" required
                        class="w-full px-3 py-2 border border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[13px] text-slate-900 bg-white">
                    <option value="">— Choisir —</option>
                    @foreach ($motifs as $code => $label)
                        <option value="{{ $code }}" {{ old('change_motif_code') === $code ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-textarea name="change_motif" label="Détail (optionnel)" rows="3" :value="old('change_motif')" />
        @else
            <p class="text-[13px] text-slate-500">Le modèle retenu correspond au modèle budgété — aucun motif à saisir.</p>
        @endif

        <div class="flex items-center justify-end gap-3 pt-4">
            <x-btn variant="secondary" href="{{ route('f04.show', $sourcing) }}">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Retenir cette offre</x-btn>
        </div>
    </form>
</div>
@endsection
