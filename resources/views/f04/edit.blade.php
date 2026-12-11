@extends('layouts.app')

@section('title', 'Modifier le sourcing')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Modifier le sourcing" description="Date de livraison annoncée et commentaires." :back="route('f04.show', $sourcing)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f04.update', $sourcing) }}" class="space-y-4">
        @csrf @method('PUT')

        <x-card title="Livraison et notes">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="announced_delivery_date" label="Date de livraison annoncée" type="date" :value="old('announced_delivery_date', optional($sourcing->announced_delivery_date)->format('Y-m-d'))" />
            </div>
            <x-textarea name="comparison_notes" label="Notes de comparaison" rows="3" :value="old('comparison_notes', $sourcing->comparison_notes)" class="mt-3" />
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f04.show', $sourcing)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
