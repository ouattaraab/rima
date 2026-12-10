@extends('layouts.app')

@section('title', 'Demander complément ' . $request->request_number)
@section('header', 'Demander un complément')

@section('content')
<x-page-header title="Demander des compléments" description="Pour la demande {{ $request->request_number }} — le demandeur recevra une notification et pourra compléter sa demande." :back="route('f03.show', $request)" />

<div class="mx-auto max-w-2xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Demande impossible">{{ $errors->first() }}</x-alert>
        </div>
    @endif

    <div class="mb-4">
        <x-alert type="warning" title="Complément demandé au demandeur">
            Le demandeur recevra une notification et pourra re-soumettre la demande une fois complétée.
        </x-alert>
    </div>

    <form method="POST" action="{{ route('f03.complement', $request) }}" class="space-y-5">
        @csrf

        <x-textarea name="notes" label="Notes / éléments manquants" rows="5" required minlength="10" placeholder="ex: Veuillez joindre le constat de sinistre et le devis réparation..." :value="old('notes')" />

        <x-input name="reexamination_date" label="Date limite (optionnelle)" type="date" :value="old('reexamination_date')" />

        <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-200">
            <x-btn variant="secondary" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="help-circle">Envoyer la demande de complément</x-btn>
        </div>
    </form>
</div>
@endsection
