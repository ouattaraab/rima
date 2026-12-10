@extends('layouts.app')
@section('title', 'Lever une réserve')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Lever la réserve" description="Réception BL n° {{ $delivery->delivery_bl_number }}" :back="route('f07.show', $delivery)" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-2xl space-y-6">
    <div class="p-6">
        <p class="text-[13px] font-semibold text-slate-900 mb-3">Réserve</p>
        <div class="flex items-center gap-2 mb-2">
            @switch($reserve->severity)
                @case('blocker')<x-badge tone="danger">Bloquante</x-badge>@break
                @case('major')<x-badge tone="warning">Majeure</x-badge>@break
                @default<x-badge tone="info">Mineure</x-badge>
            @endswitch
            <span class="text-[11px] text-slate-400">Créée le {{ $reserve->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <p class="text-[13px] text-slate-700">{{ $reserve->description }}</p>
    </div>

    <form method="POST" action="{{ route('f07.reserves.lift', [$delivery, $reserve]) }}" class="p-6 space-y-5">
        @csrf
        <x-textarea name="resolution_notes" label="Notes de résolution" rows="4" required minlength="5" placeholder="Décrire comment la réserve a été levée (échange de la pièce, document fourni, visite technique refaite…)" />
        <div class="flex items-center justify-end gap-3 pt-2">
            <x-btn variant="secondary" href="{{ route('f07.show', $delivery) }}">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Lever la réserve</x-btn>
        </div>
    </form>
</div>
@endsection
