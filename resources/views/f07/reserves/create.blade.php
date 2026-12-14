@extends('layouts.app')
@section('title', 'Nouvelle réserve')
@section('header', 'Réception conformité')
@section('content')
<div class="mx-auto max-w-5xl">

<x-page-header title="Nouvelle réserve" :description="'Réception BL n° '.$delivery->delivery_bl_number" :back="route('f07.show', $delivery)" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</x-alert>
@endif

<form method="POST" action="{{ route('f07.reserves.store', $delivery) }}" class="space-y-4">
    @csrf
    <x-card>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <x-select name="severity" label="Sévérité" required help="Une réserve bloquante empêche la mise en service tant qu’elle n’est pas levée.">
                <option value="minor">Mineure</option>
                <option value="major" selected>Majeure</option>
                <option value="blocker">Bloquante</option>
            </x-select>
            <x-textarea name="description" label="Description" rows="3" required placeholder="Non-conformité constatée (défaut, pièce manquante, document absent…)" class="md:col-span-3" />
        </div>
    </x-card>
    <div class="flex items-center justify-end gap-3">
        <x-btn variant="outline" :href="route('f07.show', $delivery)">Annuler</x-btn>
        <x-btn type="submit">Enregistrer la réserve</x-btn>
    </div>
</form>
</div>
@endsection
