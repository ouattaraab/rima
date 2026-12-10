@extends('layouts.app')
@section('title', 'Modifier immatriculation')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Modifier {{ $registration->number }}" description="Mise à jour de l'immatriculation." :back="route('f08.show', $registration)" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-4xl">
<form action="{{ route('f08.update', $registration) }}" method="POST" enctype="multipart/form-data" class="space-y-0">
    @csrf
    @method('PUT')

    <x-form-section title="Plaque" description="Numéro et dates associés.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="number" label="Numéro" :value="old('number', $registration->number)" class="font-mono" />
            <x-input type="date" name="posted_date" label="Date de pose" :value="old('posted_date', $registration->posted_date?->format('Y-m-d'))" />

            @if($registration->type === 'provisional')
                <x-input type="date" name="validity_start" label="Début de validité" :value="old('validity_start', $registration->validity_start?->format('Y-m-d'))" />
                <x-input type="date" name="validity_end" label="Fin de validité" :value="old('validity_end', $registration->validity_end?->format('Y-m-d'))" />
            @endif

            <x-input name="admin_reference" label="Réf. administrative" :value="old('admin_reference', $registration->admin_reference)" class="sm:col-span-2" />

            <x-form-field label="Nouveau document (optionnel)" for="document" class="sm:col-span-2">
                <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
            </x-form-field>
        </div>
    </x-form-section>

    <div class="flex items-center justify-end gap-3 pt-6">
        <x-btn variant="secondary" href="{{ route('f08.show', $registration) }}">Annuler</x-btn>
        <x-btn type="submit">Enregistrer</x-btn>
    </div>
</form>
</div>
@endsection
