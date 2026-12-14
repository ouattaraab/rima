@extends('layouts.app')
@section('title', 'Modifier immatriculation')
@section('header', 'Immatriculations')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header :title="'Modifier '.$registration->number" description="Mise à jour de l’immatriculation." :back="route('f08.show', $registration)" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</x-alert>
@endif

<form action="{{ route('f08.update', $registration) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @method('PUT')

    <x-card title="Plaque">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="number" label="Numéro" :value="old('number', $registration->number)" />
            <x-input type="date" name="posted_date" label="Date de pose" :value="old('posted_date', $registration->posted_date?->format('Y-m-d'))" />

            @if($registration->type === 'provisional')
                <x-input type="date" name="validity_start" label="Début de validité" :value="old('validity_start', $registration->validity_start?->format('Y-m-d'))" />
                <x-input type="date" name="validity_end" label="Fin de validité" :value="old('validity_end', $registration->validity_end?->format('Y-m-d'))" />
            @endif

            <x-input name="admin_reference" label="Réf. administrative" :value="old('admin_reference', $registration->admin_reference)" />

            <x-form-field label="Nouveau document (facultatif)" for="document">
                <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[13px]">
            </x-form-field>
        </div>
    </x-card>

    <div class="flex items-center justify-end gap-3">
        <x-btn variant="outline" :href="route('f08.show', $registration)">Annuler</x-btn>
        <x-btn type="submit">Enregistrer</x-btn>
    </div>
</form>
</div>
@endsection
