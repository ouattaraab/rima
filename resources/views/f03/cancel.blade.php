@extends('layouts.app')

@section('title', 'Annuler ' . $request->request_number)
@section('header', 'Annuler la demande')

@section('content')
<x-page-header title="Annuler la demande {{ $request->request_number }}" description="L'annulation est tracée et irréversible : la demande passe à l'état rejeté avec motif [ANNULATION DEMANDEUR]." :back="route('f03.show', $request)" />

<div class="mx-auto max-w-2xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Annulation impossible">{{ $errors->first() }}</x-alert>
        </div>
    @endif

    <div class="mb-4">
        <x-alert type="warning" title="Action irréversible">
            Après annulation, la demande ne pourra plus être modifiée ni ré-ouverte. Le motif sera enregistré dans la traçabilité (motif de rejet, préfixé [ANNULATION DEMANDEUR]).
        </x-alert>
    </div>

    <form method="POST" action="{{ route('f03.cancel', $request) }}" class="space-y-5">
        @csrf

        <x-textarea name="motif" label="Motif de l'annulation" rows="5" required minlength="5"
                    placeholder="ex: Besoin finalement satisfait par redéploiement interne..."
                    :value="old('motif')" />

        <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-200">
            <x-btn variant="secondary" :href="route('f03.show', $request)">Retour</x-btn>
            <x-btn type="submit" variant="danger" icon="cancel-01">Confirmer l'annulation</x-btn>
        </div>
    </form>
</div>
@endsection
