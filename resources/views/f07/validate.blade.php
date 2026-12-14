@extends('layouts.app')
@section('title', 'Validation DLA')
@section('header', 'Réception conformité')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Validation de la réception" :description="'BL n° '.$delivery->delivery_bl_number" :back="route('f07.show', $delivery)" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</x-alert>
@endif

@php
    $variances = $delivery->conformity_variances ?? [];
    $hasVariance = ($variances['has_blocker'] ?? false) || ($variances['has_major'] ?? false) || ($variances['has_minor'] ?? false);
    $openReserves = $delivery->reserves->where('status', 'open')->count();
    $ctf07_04_ok = !$hasVariance || $openReserves > 0;
    $missingDocs = $missingDocs ?? [];
    $missingPhotos = $missingPhotos ?? [];
    $damagesWithoutPhoto = $delivery->damages->filter(fn($d) => empty($d->photo_paths));
    $sive_ok = optional($delivery->programLine)->nature !== 'Vehicule' || $delivery->sive_control_done;
    $canValidate = !empty($delivery->chassis_number)
        && empty($missingDocs)
        && empty($missingPhotos)
        && $ctf07_04_ok
        && $damagesWithoutPhoto->isEmpty()
        && $sive_ok;

    // [conforme, libellé, détail]
    $controles = [
        [!empty($delivery->chassis_number), 'N° de châssis renseigné', $delivery->chassis_number ?: null],
        [$sive_ok, 'Contrôle SIVE (véhicules autos)', null],
        [empty($missingDocs), 'Documents administratifs', empty($missingDocs) ? null : 'Manquants : '.implode(', ', $missingDocs)],
        [empty($missingPhotos), '6 vues photographiques', empty($missingPhotos) ? null : 'Manquantes : '.implode(', ', $missingPhotos)],
        [$ctf07_04_ok, 'Réserve ouverte en cas d’écart', $hasVariance ? 'Écarts détectés, '.$openReserves.' réserve(s) ouverte(s)' : 'Aucun écart'],
        [$damagesWithoutPhoto->isEmpty(), 'Chaque dommage a au moins une photo', $damagesWithoutPhoto->isEmpty() ? null : $damagesWithoutPhoto->count().' dommage(s) sans photo'],
    ];
@endphp

<div class="space-y-4">
    <x-card title="Contrôles avant validation">
        <ul>
            @foreach($controles as [$ok, $libelle, $detail])
                <li class="flex items-start justify-between gap-3 py-2 border-b-2 border-white last:border-b-0">
                    <div class="min-w-0">
                        <p class="text-[13px] text-slate-900">{{ $libelle }}</p>
                        @if($detail)<p class="text-[12px] text-slate-500">{{ $detail }}</p>@endif
                    </div>
                    <x-badge :tone="$ok ? 'success' : 'danger'">{{ $ok ? 'Conforme' : 'À compléter' }}</x-badge>
                </li>
            @endforeach
        </ul>
    </x-card>

    @if($canValidate)
        <x-alert type="success" title="Prêt à valider">
            Le véhicule sera créé avec le statut « Disponible », la ligne de programme passera à « Livrée » et la DLA, la DFC et la DBCG seront notifiées.
        </x-alert>
    @else
        <x-alert type="danger" title="Prérequis non remplis">Complétez les éléments signalés ci-dessus avant de valider.</x-alert>
    @endif

    <form method="POST" action="{{ route('f07.validate', $delivery) }}" class="space-y-4"
          data-confirm="Le véhicule sera créé dans le parc et la fiche ne sera plus modifiable." data-confirm-title="Valider la réception ?" data-confirm-label="Valider">
        @csrf
        <x-card>
            <x-textarea name="comment" label="Commentaire DLA (facultatif)" rows="3" placeholder="Observations éventuelles sur la réception…" />
        </x-card>

        <div class="flex items-center justify-end gap-3">
            <x-btn variant="outline" :href="route('f07.show', $delivery)">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02" :disabled="! $canValidate">Valider la réception</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
