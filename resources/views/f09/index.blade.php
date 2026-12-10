@extends('layouts.app')
@section('title', 'Dossier photographique — ' . $vehicle->chassis_number)
@section('header', 'Dossier photographique')
@section('content')

<div x-data="{ lightboxSrc: null, lightboxCaption: '' }"
     @lightbox-open.window="lightboxSrc = $event.detail.src; lightboxCaption = $event.detail.caption">

    <nav class="text-[12px] text-slate-500 mb-4">
        <a href="{{ route('vehicles.index') }}" class="hover:text-[#2DB56B] underline">Véhicules</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('vehicles.show', $vehicle->id) }}" class="hover:text-[#2DB56B] underline">{{ $vehicle->chassis_number ?? $vehicle->id }}</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="text-slate-900 font-medium">Dossier photographique</span>
    </nav>

    <x-page-header title="Dossier photographique" description="Véhicule : {{ $vehicle->chassis_number ?? $vehicle->id }}">
        <x-slot name="actions">
            @can('photos.manage')
                <x-btn icon="plus-sign" href="{{ route('f09.create', ['vehicle' => $vehicle->id, 'step' => $step]) }}">Ajouter photos</x-btn>
            @endcan
        </x-slot>
    </x-page-header>

    {{-- Onglets étape --}}
    <div class="border-b border-slate-200 mb-6">
        <nav class="flex gap-6 flex-wrap">
            @foreach($allowedSteps as $s)
                <a href="{{ route('f09.index', ['vehicle' => $vehicle->id, 'step' => $s]) }}"
                   class="py-3 px-1 border-b-2 text-[13px] font-medium capitalize transition-colors
                          {{ $s === $step ? 'border-[#2DB56B] text-[#2DB56B]' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                    {{ str_replace('_', ' ', $s) }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Complétion --}}
    <div class="p-5 mb-6">
        <div class="flex items-center justify-between mb-3">
            <p class="text-[13px] font-semibold text-slate-900">Complétion étape : <span class="capitalize">{{ str_replace('_', ' ', $step) }}</span></p>
            <span class="text-xl font-bold {{ $completion['percent'] === 100 ? 'text-emerald-600' : 'text-amber-600' }}">
                {{ $completion['percent'] }}%
            </span>
        </div>
        <div class="w-full bg-slate-100 h-2 overflow-hidden">
            <div class="h-2 {{ $completion['percent'] === 100 ? 'bg-emerald-500' : 'bg-amber-500' }}"
                 style="width: {{ $completion['percent'] }}%"></div>
        </div>

        @if(!empty($completion['missing']))
            <div class="mt-4">
                <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-2">Vues manquantes</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($completion['missing'] as $v)
                        <x-badge tone="danger" size="sm">{{ str_replace('_', ' ', $v) }}</x-badge>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Galerie --}}
    @if($photos->isEmpty())
        <x-empty-state title="Aucune photo pour cette étape" description="Ajoutez les premières photos du dossier." icon="camera-01" />
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            @foreach($photos as $photo)
                @include('f09._photo-card', ['photo' => $photo])
            @endforeach
        </div>
    @endif

    {{-- Lightbox --}}
    <div x-show="lightboxSrc" x-cloak
         class="fixed inset-0 bg-black/90 z-50 flex items-center justify-center p-4"
         @click="lightboxSrc = null"
         @keydown.escape.window="lightboxSrc = null">
        <button @click.stop="lightboxSrc = null"
                class="absolute top-4 right-4 text-white hover:text-slate-300 text-4xl font-light">&times;</button>
        <img :src="lightboxSrc" class="max-w-full max-h-full object-contain" @click.stop>
        <div class="absolute bottom-4 left-0 right-0 text-center text-white text-[13px] capitalize" x-text="lightboxCaption.replace(/_/g, ' ')"></div>
    </div>
</div>
@endsection
