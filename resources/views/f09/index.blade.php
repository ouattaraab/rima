@extends('layouts.app')
@section('title', 'Dossier photographique — ' . $vehicle->chassis_number)
@section('header', 'Dossier photographique')
@section('content')

@php
    $vues = ['avant'=>'Avant','arriere'=>'Arrière','cote_gauche'=>'Côté gauche','cote_droit'=>'Côté droit','habitacle'=>'Habitacle','tableau_bord'=>'Tableau de bord','plaque'=>'Plaque','chassis'=>'Châssis','dommage'=>'Dommage / réserve','autre'=>'Autre'];
    $etapes = ['reception' => 'Réception'];
@endphp

<div x-data="{ lightboxSrc: null, lightboxCaption: '' }"
     @lightbox-open.window="lightboxSrc = $event.detail.src; lightboxCaption = $event.detail.caption"
     class="space-y-4">

    <x-page-header title="Dossier photographique" :description="'Véhicule : '.($vehicle->chassis_number ?? $vehicle->id)" :back="route('vehicles.show', $vehicle->id)">
        <x-slot name="actions">
            @can('photos.manage')
                <x-btn icon="plus-sign" :href="route('f09.create', ['vehicle' => $vehicle->id, 'step' => $step])">Ajouter des photos</x-btn>
            @endcan
        </x-slot>
    </x-page-header>

    @if(session('warning'))
        <x-alert type="warning" :title="session('warning')">
            @foreach((array) session('batch_errors', []) as $err)<p>{{ $err }}</p>@endforeach
        </x-alert>
    @endif
    @if($errors->any())
        <x-alert type="danger">
            @foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach
        </x-alert>
    @endif

    <nav class="flex flex-wrap gap-2" aria-label="Étapes">
        @foreach($allowedSteps as $s)
            <x-btn size="sm" :variant="$s === $step ? 'primary' : 'secondary'" :href="route('f09.index', ['vehicle' => $vehicle->id, 'step' => $s])">{{ $etapes[$s] ?? ucfirst(str_replace('_', ' ', $s)) }}</x-btn>
        @endforeach
    </nav>

    <x-card :title="'Complétion — '.($etapes[$step] ?? ucfirst(str_replace('_', ' ', $step)))">
        <x-slot name="actions">
            <x-badge :tone="$completion['percent'] === 100 ? 'success' : 'warning'">{{ $completion['percent'] }} %</x-badge>
        </x-slot>
        <div class="w-full bg-white h-2 rounded-full overflow-hidden">
            <div class="h-2 {{ $completion['percent'] === 100 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $completion['percent'] }}%"></div>
        </div>

        @if(!empty($completion['missing']))
            <div class="flex flex-wrap items-center gap-2 mt-3">
                <span class="text-[12px] text-slate-500">Vues manquantes :</span>
                @foreach($completion['missing'] as $v)
                    <x-badge tone="danger" size="sm">{{ $vues[$v] ?? str_replace('_', ' ', $v) }}</x-badge>
                @endforeach
            </div>
        @endif
    </x-card>

    @if($photos->isEmpty())
        <x-empty-state title="Aucune photo pour cette étape" description="Ajoutez les premières photos du dossier." icon="camera-01" />
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            @foreach($photos as $photo)
                @include('f09._photo-card', ['photo' => $photo])
            @endforeach
        </div>
    @endif

    {{-- Visionneuse --}}
    <div x-show="lightboxSrc" x-cloak
         class="fixed inset-0 bg-black/90 z-50 flex items-center justify-center p-4"
         @click="lightboxSrc = null"
         @keydown.escape.window="lightboxSrc = null">
        <button type="button" @click.stop="lightboxSrc = null" aria-label="Fermer"
                class="absolute top-4 right-4 w-10 h-10 rounded-full flex items-center justify-center text-white hover:bg-white/10 cursor-pointer">
            <x-icon name="cancel-01" size="lg" />
        </button>
        <img :src="lightboxSrc" :alt="lightboxCaption" class="max-w-full max-h-full object-contain" @click.stop>
        <div class="absolute bottom-4 left-0 right-0 text-center text-white text-[13px]" x-text="lightboxCaption"></div>
    </div>
</div>
@endsection
