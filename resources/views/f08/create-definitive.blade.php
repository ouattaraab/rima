@extends('layouts.app')
@section('title', 'Nouvelle immatriculation définitive')
@section('header', 'Immatriculations')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Immatriculation définitive" description="Nouvelle plaque permanente avec carte grise." :back="route('f08.index')" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</x-alert>
@endif

<form action="{{ route('f08.store.definitive') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
    x-data="{
        expected: @js($vehicle?->chassis_number ?? ''),
        provided: @js(old('chassis_number', '')),
        get discrepancy() {
            return this.expected && this.provided && this.expected !== this.provided;
        }
    }">
    @csrf

    <x-card title="Véhicule">
        @if($vehicle)
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <dl class="prima-dl">
                <div><dt>Châssis attendu</dt><dd class="font-mono font-semibold">{{ $vehicle->chassis_number ?? '?' }}</dd></div>
            </dl>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-input name="vehicle_id" label="Identifiant du véhicule" required placeholder="UUID du véhicule" />
            </div>
        @endif
    </x-card>

    <x-card title="Plaque et carte grise" description="Numéro et châssis tels qu’imprimés sur la carte grise.">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-input name="number" label="Numéro définitif" :help="'Exemple : '.app(\App\Domain\Incorporation\Services\PrmResolver::class)->registrationNumberExample()" required />
            <x-input type="date" name="issue_date" label="Date de délivrance" required :value="old('issue_date', now()->toDateString())" />
            <x-input name="chassis_number" label="Châssis sur la carte grise" required x-model="provided" />
            <div x-show="discrepancy" x-cloak class="md:col-span-3">
                <x-alert type="danger" title="Divergence de châssis">
                    L’enregistrement sera refusé tant que le châssis ne correspondra pas à <span class="font-mono">{{ $vehicle?->chassis_number ?? '' }}</span>.
                </x-alert>
            </div>
        </div>
    </x-card>

    <x-card title="Administratif">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-input name="admin_reference" label="Réf. mairie / préfecture" />
            <x-input type="date" name="posted_date" label="Date de pose des plaques" required :value="old('posted_date', now()->toDateString())" />
            <x-form-field label="Carte grise (PDF ou image)" for="document" required>
                <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png" required class="w-full text-[13px]">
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
