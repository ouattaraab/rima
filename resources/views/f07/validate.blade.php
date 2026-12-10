@extends('layouts.app')
@section('title', 'Validation DLA')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Validation de la réception" description="BL n° {{ $delivery->delivery_bl_number }}" :back="route('f07.show', $delivery)" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

@php
    $variances = $delivery->conformity_variances ?? [];
    $hasVariance = ($variances['has_blocker'] ?? false) || ($variances['has_major'] ?? false) || ($variances['has_minor'] ?? false);
    $openReserves = $delivery->reserves->where('status', 'open')->count();
    $ctf07_04_ok = !$hasVariance || $openReserves > 0;
    $missingDocs = $missingDocs ?? [];
    $missingPhotos = $missingPhotos ?? [];
    $damagesWithoutPhoto = $delivery->damages->filter(fn($d) => empty($d->photo_paths));
    $canValidate = !empty($delivery->chassis_number)
        && empty($missingDocs)
        && empty($missingPhotos)
        && $ctf07_04_ok
        && $damagesWithoutPhoto->isEmpty()
        && (optional($delivery->programLine)->nature !== 'Vehicule' || $delivery->sive_control_done);
@endphp

<div class="mx-auto max-w-3xl space-y-6">
    <div class="p-6 bg-white rounded-lg border border-slate-200">
        <p class="text-[13px] font-semibold text-slate-900 mb-4">Checklist de validation CDC</p>
        <ul class="text-[13px] space-y-2">
            <li class="flex items-start gap-2">
                <span>{{ !empty($delivery->chassis_number) ? '✅' : '❌' }}</span>
                <span class="text-slate-700">RG-F07-02 : N° châssis renseigné — <span class="font-mono text-[12px]">{{ $delivery->chassis_number ?: '—' }}</span></span>
            </li>
            <li class="flex items-start gap-2">
                <span>{{ (optional($delivery->programLine)->nature !== 'Vehicule' || $delivery->sive_control_done) ? '✅' : '❌' }}</span>
                <span class="text-slate-700">Contrôle SIVE (si véhicule auto)</span>
            </li>
            <li class="flex items-start gap-2">
                <span>{{ empty($missingDocs) ? '✅' : '❌' }}</span>
                <span class="text-slate-700">CT-F07-02 : documents administratifs
                    @if(!empty($missingDocs))
                        <span class="text-[12px] text-rose-700">— manquants : {{ implode(', ', $missingDocs) }}</span>
                    @endif
                </span>
            </li>
            <li class="flex items-start gap-2">
                <span>{{ empty($missingPhotos) ? '✅' : '❌' }}</span>
                <span class="text-slate-700">CT-F07-03 : 6 vues photos F09
                    @if(!empty($missingPhotos))
                        <span class="text-[12px] text-rose-700">— manquants : {{ implode(', ', $missingPhotos) }}</span>
                    @endif
                </span>
            </li>
            <li class="flex items-start gap-2">
                <span>{{ $ctf07_04_ok ? '✅' : '❌' }}</span>
                <span class="text-slate-700">CT-F07-04 : réserve ouverte si écart ({{ $hasVariance ? 'écarts détectés → '.$openReserves.' réserve(s) ouverte(s)' : 'pas d\'écart' }})</span>
            </li>
            <li class="flex items-start gap-2">
                <span>{{ $damagesWithoutPhoto->isEmpty() ? '✅' : '❌' }}</span>
                <span class="text-slate-700">CT-F07-05 : chaque dommage a au moins une photo
                    @if($damagesWithoutPhoto->isNotEmpty())
                        <span class="text-[12px] text-rose-700">— {{ $damagesWithoutPhoto->count() }} dommage(s) sans photo</span>
                    @endif
                </span>
            </li>
        </ul>
    </div>

    <form method="POST" action="{{ route('f07.validate', $delivery) }}" class="p-6 bg-white rounded-lg border border-slate-200 space-y-5">
        @csrf
        <x-textarea name="comment" label="Commentaire DLA (optionnel)" rows="3" placeholder="Observations éventuelles sur la réception…" />

        <div class="border-l-4 {{ $canValidate ? 'border-emerald-500 bg-emerald-50' : 'border-rose-500 bg-rose-50' }} px-4 py-3 text-[12px]">
            @if($canValidate)
                <p class="font-semibold text-emerald-900">✅ Prêt à valider.</p>
                <ul class="list-disc pl-5 mt-1 space-y-0.5 text-emerald-800">
                    <li>Le véhicule sera créé avec le statut « Disponible » (current_status) — RG-F07-06.</li>
                    <li>La ligne de programme passera à « delivered ».</li>
                    <li>Notification envoyée à DLA + validateur DLA + DFC + DBCG.</li>
                </ul>
            @else
                <p class="font-semibold text-rose-900">❌ Prérequis non remplis.</p>
                <p class="text-rose-800 mt-1">Complétez les éléments manquants ci-dessus avant de valider.</p>
            @endif
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <x-btn variant="secondary" href="{{ route('f07.show', $delivery) }}">Annuler</x-btn>
            <button type="submit" {{ $canValidate ? '' : 'disabled' }} class="rounded-full inline-flex items-center gap-2 px-4 py-2 text-white text-[13px] {{ $canValidate ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-300 cursor-not-allowed' }}">
                ✓ Valider la réception
            </button>
        </div>
    </form>
</div>
@endsection
