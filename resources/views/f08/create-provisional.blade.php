@extends('layouts.app')
@section('title', 'Nouvelle immatriculation provisoire')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculation provisoire" description="Nouvelle plaque provisoire à durée limitée." :back="route('f08.index')" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-4xl">
<form action="{{ route('f08.store.provisional') }}" method="POST" enctype="multipart/form-data" class="space-y-0"
    x-data="{
        issue_date: '{{ old('issue_date', now()->toDateString()) }}',
        validity_end: '{{ old('validity_end') }}',
        get daysBetween() {
            if (!this.issue_date || !this.validity_end) return 0;
            const s = new Date(this.issue_date);
            const e = new Date(this.validity_end);
            return Math.round((e - s) / 86400000);
        }
    }">
    @csrf

    <x-form-section title="Véhicule" description="Véhicule concerné par l'immatriculation.">
        @if($vehicle)
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <div class="bg-slate-50 px-4 py-3 text-[13px]">
                <p>Châssis : <strong class="font-mono text-slate-900">{{ $vehicle->chassis_number ?? '?' }}</strong></p>
                <p class="text-slate-600 mt-1">Marque / Modèle : {{ $vehicle->brand_name ?? '?' }} {{ $vehicle->model_name ?? '' }}</p>
            </div>
        @else
            <x-input name="vehicle_id" label="UUID véhicule" required placeholder="UUID véhicule" class="font-mono" />
        @endif
    </x-form-section>

    <x-form-section title="Plaque" description="Numéro (format CDC CT-F08-01) et période de validité (min 14 jours).">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="number" label="Numéro provisoire (ex : {{ app(\App\Domain\Incorporation\Services\PrmResolver::class)->registrationNumberExample() }})" required class="font-mono" />
            <x-input type="date" name="issue_date" label="Date d'émission" required x-model="issue_date" />
            <x-input type="date" name="validity_start" label="Début de validité" />
            <div>
                <x-input type="date" name="validity_end" label="Fin de validité" required x-model="validity_end" />
                <p class="text-[12px] mt-1" :class="daysBetween >= 14 ? 'text-emerald-600' : 'text-rose-600'">
                    Durée : <span x-text="daysBetween"></span> jours (min 14 — CT-F08-02)
                </p>
            </div>
        </div>
    </x-form-section>

    <x-form-section title="Administratif" description="Référence et document scanné (PDF / image).">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="admin_reference" label="Réf. administrative" />
            <x-input type="date" name="posted_date" label="Date de pose" />
            <x-form-field label="Document" for="document" class="sm:col-span-2">
                <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
            </x-form-field>
        </div>
    </x-form-section>

    <div class="flex items-center justify-end gap-3 pt-6">
        <x-btn variant="secondary" href="{{ route('f08.index') }}">Annuler</x-btn>
        <x-btn type="submit">Créer</x-btn>
    </div>
</form>
</div>
@endsection
