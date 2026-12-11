@extends('layouts.app')

@section('title', 'Rejeter ' . $request->request_number)
@section('header', 'Rejeter la demande')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Rejeter la demande ' . $request->request_number" description="Le motif sera envoyé au demandeur." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Rejet impossible">{{ $errors->first() }}</x-alert>
    @endif

    <x-alert type="warning" title="Décision définitive">Une demande rejetée est conservée en lecture seule.</x-alert>

    <form method="POST" action="{{ route('f03.reject', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-textarea name="motif" label="Motif du rejet" rows="3" required minlength="10" :value="old('motif')" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" variant="danger" icon="cancel-01">Rejeter définitivement</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
