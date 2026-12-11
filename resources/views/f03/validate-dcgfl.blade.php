@extends('layouts.app')

@section('title', 'Décision DCGFL ' . $request->request_number)
@section('header', 'Décision DCGFL')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Décision DCGFL — ' . $request->request_number" description="Validez la demande, ou demandez un complément, reportez-la ou rejetez-la." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Décision impossible">{{ $errors->first() }}</x-alert>
    @endif

    <x-card>
        <dl class="prima-dl">
            <div><dt>Demandeur</dt><dd>{{ $request->creator?->full_name ?: '—' }} ({{ $request->requesting_direction }})</dd></div>
            <div><dt>Validée DBCG par</dt><dd>{{ $request->dbcgDecider?->full_name ?: '—' }} le {{ $request->dbcg_decision_date?->format('d/m/Y') }}</dd></div>
            <div><dt>Enveloppe</dt><dd class="font-bold">{{ number_format((float) $request->unit_estimate * (int) $request->quantity, 0, ',', ' ') }} FCFA</dd></div>
            <div><dt>Motif DBCG</dt><dd>{{ $request->dbcg_decision_motif ?: '—' }}</dd></div>
        </dl>
    </x-card>

    <x-card title="Valider la demande" description="Crée la ligne de programme et notifie la DLA.">
        <form method="POST" action="{{ route('f03.validate.dcgfl', $request) }}" class="space-y-3">
            @csrf
            <x-textarea name="motif" label="Motif de co-validation" rows="3" required minlength="10" :value="old('motif')" />
            <div class="flex justify-end">
                <x-btn type="submit" icon="checkmark-circle-02">Co-valider la demande</x-btn>
            </div>
        </form>
    </x-card>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <span class="text-[13px] text-slate-500">Autre décision :</span>
        <div class="flex flex-wrap gap-2">
            <x-btn variant="outline" icon="help-circle" :href="route('f03.complement.dcgfl.form', $request)">Demander un complément</x-btn>
            <x-btn variant="outline" icon="clock-01" :href="route('f03.report.dcgfl.form', $request)">Reporter</x-btn>
            <x-btn variant="danger-outline" icon="cancel-01" :href="route('f03.reject.dcgfl.form', $request)">Rejeter</x-btn>
        </div>
    </div>
</div>
</div>
@endsection
