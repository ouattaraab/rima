@extends('layouts.app')

@section('title', 'Décision DCGFL ' . $request->request_number)
@section('header', 'Décision DCGFL')

@section('content')
<x-page-header title="Décision DCGFL — {{ $request->request_number }}" description="Étape 2 du BPMN F03 — 4 décisions possibles : Valider, Demander un complément, Reporter, Rejeter." :back="route('f03.show', $request)" />

<div class="mx-auto max-w-3xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Décision impossible">{{ $errors->first() }}</x-alert>
        </div>
    @endif

    <div class="rounded-lg border border-slate-200 bg-white p-5 text-[13px] space-y-2 mb-5">
        <p><span class="text-slate-500">Demandeur :</span> <strong class="text-slate-900">{{ $request->creator?->full_name ?: '—' }}</strong> ({{ $request->requesting_direction }})</p>
        <p><span class="text-slate-500">Validée DBCG par :</span> <strong class="text-slate-900">{{ $request->dbcgDecider?->full_name ?: '—' }}</strong> le {{ $request->dbcg_decision_date?->format('d/m/Y') }}</p>
        <p><span class="text-slate-500">Motif DBCG :</span> <em class="text-slate-700">{{ $request->dbcg_decision_motif }}</em></p>
        <p class="pt-2 border-t border-slate-100 mt-2"><span class="text-slate-500">Enveloppe :</span> <strong class="text-slate-900 font-mono">{{ number_format((float) $request->unit_estimate * (int) $request->quantity, 0, ',', ' ') }} FCFA</strong></p>
    </div>

    {{-- Option 1 : Valider --}}
    <div class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-5 mb-4">
        <h3 class="font-semibold text-emerald-900 mb-1">Valider la demande</h3>
        <p class="text-[13px] text-slate-700 mb-4">Crée la ligne de programme au statut Planifié et notifie la DLA pour sourcing F04.</p>

        <form method="POST" action="{{ route('f03.validate.dcgfl', $request) }}" class="space-y-4">
            @csrf
            <x-textarea name="motif" label="Motif de co-validation DCGFL" rows="3" required minlength="10" :value="old('motif')" />
            <div class="flex items-center justify-end">
                <x-btn type="submit" icon="checkmark-circle-02">Co-valider la demande</x-btn>
            </div>
        </form>
    </div>

    {{-- Options 2/3/4 : Complément / Report / Rejet --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <a href="{{ route('f03.complement.dcgfl.form', $request) }}" class="block rounded-lg border border-amber-200 bg-amber-50/40 p-4 hover:bg-amber-50 transition">
            <h4 class="font-semibold text-amber-900 text-sm mb-1">Demander un complément</h4>
            <p class="text-[12px] text-slate-700">Retour au gestionnaire DBCG ; après re-soumission, la demande revient directement à l'étape DCGFL.</p>
        </a>
        <a href="{{ route('f03.report.dcgfl.form', $request) }}" class="block rounded-lg border border-blue-200 bg-blue-50/40 p-4 hover:bg-blue-50 transition">
            <h4 class="font-semibold text-blue-900 text-sm mb-1">Reporter</h4>
            <p class="text-[12px] text-slate-700">Remise à l'ordre du jour à une date de réexamen (RG-F03-09).</p>
        </a>
        <a href="{{ route('f03.reject.dcgfl.form', $request) }}" class="block rounded-lg border border-rose-200 bg-rose-50/40 p-4 hover:bg-rose-50 transition">
            <h4 class="font-semibold text-rose-900 text-sm mb-1">Rejeter</h4>
            <p class="text-[12px] text-slate-700">Décision terminale ; demande conservée en lecture seule (RG-F03-09).</p>
        </a>
    </div>

    <div class="flex items-center justify-end gap-3 pt-5 mt-5 border-t border-slate-200">
        <x-btn variant="secondary" :href="route('f03.show', $request)">Annuler</x-btn>
    </div>
</div>
@endsection
