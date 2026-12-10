@extends('layouts.app')
@section('title', 'Nouvelle réserve')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Nouvelle réserve" description="Réception BL n° {{ $delivery->delivery_bl_number }}" :back="route('f07.show', $delivery)" />

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-2xl">
<form method="POST" action="{{ route('f07.reserves.store', $delivery) }}" class="p-6 space-y-5">
    @csrf
    <x-select name="severity" label="Sévérité" required help="Bloquante = empêche la mise en service tant qu'elle n'est pas levée.">
        <option value="minor">Mineure</option>
        <option value="major" selected>Majeure</option>
        <option value="blocker">Bloquante</option>
    </x-select>
    <x-textarea name="description" label="Description" rows="5" required placeholder="Décrire précisément la non-conformité (défaut, pièce manquante, document absent…)" />
    <div class="flex items-center justify-end gap-3 pt-2">
        <x-btn variant="secondary" href="{{ route('f07.show', $delivery) }}">Annuler</x-btn>
        <x-btn type="submit">Enregistrer la réserve</x-btn>
    </div>
</form>
</div>
@endsection
