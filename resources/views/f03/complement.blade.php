@extends('layouts.app')

@section('title', 'Demander complément ' . $request->request_number)
@section('header', 'Demander un complément')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Demander des compléments — ' . $request->request_number" description="Le demandeur sera notifié et pourra compléter puis soumettre à nouveau sa demande." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Demande impossible">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('f03.complement', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-textarea name="notes" label="Éléments manquants" rows="3" required minlength="10" placeholder="Ex. : joindre le constat de sinistre et le devis de réparation" :value="old('notes')" />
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
