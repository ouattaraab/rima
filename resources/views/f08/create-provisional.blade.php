@extends('layouts.app')
@section('title', 'Nouvelle immatriculation provisoire')
@section('header', 'Immatriculations')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Immatriculation provisoire" description="Nouvelle plaque provisoire à durée limitée." :back="route('f08.index')" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</x-alert>
@endif

<form action="{{ route('f08.store.provisional') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
    x-data="{
        issue_date: @js(old('issue_date', now()->toDateString())),
        validity_end: @js(old('validity_end', '')),
        get daysBetween() {
            if (!this.issue_date || !this.validity_end) return 0;
            const s = new Date(this.issue_date);
            const e = new Date(this.validity_end);
            return Math.round((e - s) / 86400000);
        }
    }">
    @csrf

    <x-card title="Véhicule">
        @if($vehicle)
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <dl class="prima-dl">
                <div><dt>Châssis</dt><dd class="font-mono font-semibold">{{ $vehicle->chassis_number ?? '?' }}</dd></div>
                <div><dt>Marque / Modèle</dt><dd>{{ $vehicle->brand_name ?? $vehicle->brand ?? '?' }} {{ $vehicle->model_name ?? $vehicle->model ?? '' }}</dd></div>
            </dl>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-input name="vehicle_id" label="Identifiant du véhicule" required placeholder="UUID du véhicule" />
            </div>
        @endif
    </x-card>

    <x-card title="Plaque" description="Période de validité de 14 jours au minimum.">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
            <x-input name="number" label="Numéro provisoire" :help="'Exemple : '.app(\App\Domain\Incorporation\Services\PrmResolver::class)->registrationNumberExample()" required />
            <x-input type="date" name="issue_date" label="Date d’émission" required x-model="issue_date" />
            <x-input type="date" name="validity_start" label="Début de validité" />
            <div>
                <x-input type="date" name="validity_end" label="Fin de validité" required x-model="validity_end" />
                <p class="text-[12px] mt-1" :class="daysBetween >= 14 ? 'text-emerald-600' : 'text-rose-600'">
                    Durée : <span x-text="daysBetween"></span> jours (minimum 14)
                </p>
            </div>
        </div>
    </x-card>

    <x-card title="Administratif">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-input name="admin_reference" label="Réf. administrative" />
            <x-input type="date" name="posted_date" label="Date de pose" />
            <x-form-field label="Document (PDF ou image)" for="document">
                <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[13px]">
            </x-form-field>
        </div>
    </x-card>

    <div class="flex items-center justify-end gap-3">
        <x-btn variant="outline" :href="route('f08.index')">Annuler</x-btn>
        <x-btn type="submit">Créer l’immatriculation</x-btn>
    </div>
</form>
</div>
@endsection
