@extends('layouts.app')

@section('title', 'Complément DCGFL ' . $request->request_number)
@section('header', 'Demander un complément (DCGFL)')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Demander des compléments (DCGFL) — ' . $request->request_number" description="Le gestionnaire DBCG sera notifié. Après nouvelle soumission, la demande revient directement à la DCGFL." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Demande impossible">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('f03.complement.dcgfl', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-textarea name="notes" label="Éléments manquants" rows="3" required minlength="10" placeholder="Ex. : joindre la note de cadrage actualisée" :value="old('notes')" />
                <x-input name="reexamination_date" label="Date limite (facultative)" type="date" :value="old('reexamination_date')" class="sm:max-w-xs" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="help-circle">Envoyer la demande</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
