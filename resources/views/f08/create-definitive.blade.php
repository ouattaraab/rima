@extends('layouts.app')
@section('title', 'Nouvelle immatriculation définitive')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculation définitive" description="Nouvelle plaque permanente avec carte grise." :back="route('f08.index')" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-4xl">
<form action="{{ route('f08.store.definitive') }}" method="POST" enctype="multipart/form-data" class="space-y-0"
    x-data="{
        expected: '{{ $vehicle?->chassis_number ?? '' }}',
        provided: '{{ old('chassis_number') }}',
        get discrepancy() {
            return this.expected && this.provided && this.expected !== this.provided;
        }
    }">
    @csrf

    <x-form-section title="Véhicule" description="Véhicule concerné par l'immatriculation définitive.">
        @if($vehicle)
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <div class="bg-slate-50 px-4 py-3 text-[13px]">
                Châssis attendu : <strong class="font-mono text-slate-900">{{ $vehicle->chassis_number ?? '?' }}</strong>
            </div>
        @else
            <x-input name="vehicle_id" label="UUID véhicule" required placeholder="UUID véhicule" class="font-mono" />
        @endif
    </x-form-section>

    <x-form-section title="Plaque et carte grise" description="Numéro de plaque (format CT-F08-01) et châssis tels qu'imprimés sur la carte grise.">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="number" label="Numéro définitif (ex : {{ app(\App\Domain\Incorporation\Services\PrmResolver::class)->registrationNumberExample() }})" required class="font-mono" />
            <x-input type="date" name="issue_date" label="Date de délivrance" required :value="old('issue_date', now()->toDateString())" />
            <div class="sm:col-span-2">
                <x-input name="chassis_number" label="Châssis sur la carte grise" required x-model="provided" class="font-mono" />
                <div x-show="discrepancy" x-cloak class="mt-2 border-l-4 border-rose-500 bg-rose-50 px-4 py-2 text-[12px] text-rose-700">
                    Divergence détectée : <strong>CT-F08-04 bloquant</strong>. L'enregistrement sera refusé tant que le châssis ne correspondra pas à <code>{{ $vehicle?->chassis_number ?? '' }}</code>.
                </div>
            </div>
        </div>
    </x-form-section>

    <x-form-section title="Administratif" description="Référence préfecture / mairie, scan carte grise, date de pose plaques (RG-F08-02).">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-input name="admin_reference" label="Réf. mairie/préfecture" />
            <x-input type="date" name="posted_date" label="Date de pose plaques définitives" required :value="old('posted_date', now()->toDateString())" />
            <x-form-field label="Carte grise (PDF/image) — CT-F08-03" for="document" required class="sm:col-span-2">
                <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png" required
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
