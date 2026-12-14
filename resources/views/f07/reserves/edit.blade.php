@extends('layouts.app')
@section('title', 'Lever une réserve')
@section('header', 'Réception conformité')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Lever la réserve" :description="'Réception BL n° '.$delivery->delivery_bl_number" :back="route('f07.show', $delivery)" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</x-alert>
@endif

<div class="space-y-4">
    <x-card title="Réserve" :description="'Créée le '.$reserve->created_at->format('d/m/Y H:i')">
        <x-slot name="actions">
            @switch($reserve->severity)
                @case('blocker')
                    <x-badge tone="danger">Bloquante</x-badge>
                    @break
                @case('major')
                    <x-badge tone="warning">Majeure</x-badge>
                    @break
                @default
                    <x-badge tone="info">Mineure</x-badge>
            @endswitch
        </x-slot>
        <p class="text-[13px] text-slate-700">{{ $reserve->description }}</p>
    </x-card>

    <form method="POST" action="{{ route('f07.reserves.lift', [$delivery, $reserve]) }}" class="space-y-4">
        @csrf
        <x-card>
            <x-textarea name="resolution_notes" label="Notes de résolution" rows="3" required minlength="5" placeholder="Comment la réserve a été levée (pièce échangée, document fourni, visite refaite…)" />
        </x-card>
        <div class="flex items-center justify-end gap-3">
            <x-btn variant="outline" :href="route('f07.show', $delivery)">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Lever la réserve</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
