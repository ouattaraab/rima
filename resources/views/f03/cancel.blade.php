@extends('layouts.app')

@section('title', 'Annuler ' . $request->request_number)
@section('header', 'Annuler la demande')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Annuler la demande ' . $request->request_number" description="L’annulation est tracée et définitive." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Annulation impossible">{{ $errors->first() }}</x-alert>
    @endif

    <x-alert type="warning" title="Action irréversible">
        La demande passera à l’état « Rejetée » et ne pourra plus être modifiée ni rouverte.
    </x-alert>

    <form method="POST" action="{{ route('f03.cancel', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-textarea name="motif" label="Motif de l’annulation" rows="3" required minlength="5" placeholder="Ex. : besoin finalement satisfait par redéploiement interne" :value="old('motif')" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.show', $request)">Retour</x-btn>
            <x-btn type="submit" variant="danger" icon="cancel-01">Annuler la demande</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
