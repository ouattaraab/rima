@extends('layouts.app')

@section('title', 'Rejeter ' . $request->request_number)
@section('header', 'Rejeter la demande')

@section('content')
<x-page-header title="Rejeter la demande {{ $request->request_number }}" description="Une demande rejetée est conservée en lecture seule (RG-F03-09)." :back="route('f03.show', $request)" />

<div class="mx-auto max-w-2xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Rejet impossible">{{ $errors->first() }}</x-alert>
        </div>
    @endif

    <div class="mb-4">
        <x-alert type="warning" title="Décision terminale">
            Une demande rejetée est conservée en lecture seule (RG-F03-09). Le motif sera envoyé au demandeur.
        </x-alert>
    </div>

    <form method="POST" action="{{ route('f03.reject', $request) }}" class="space-y-5">
        @csrf

        <x-textarea name="motif" label="Motif de rejet" rows="5" required minlength="10" placeholder="Justification obligatoire du rejet..." :value="old('motif')" />

        <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-200">
            <x-btn variant="secondary" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" variant="danger" icon="cancel-01">Rejeter définitivement</x-btn>
        </div>
    </form>
</div>
@endsection
