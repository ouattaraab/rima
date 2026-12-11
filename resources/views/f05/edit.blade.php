@extends('layouts.app')

@section('title', 'Modifier ' . $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header :title="'Modifier ' . $order->order_number" description="Financement et conditions de livraison." :back="route('f05.show', $order)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f05.update', $order) }}" class="space-y-4">
        @csrf @method('PUT')

        <x-card title="Financement et livraison">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-select name="financing_mode" label="Mode de financement" :value="old('financing_mode', $order->financing_mode)" :options="['funds_own' => 'Fonds propres', 'credit_bail' => 'Crédit-bail']" />
                <x-input name="expected_delivery_date" label="Date de livraison souhaitée" type="date" :value="old('expected_delivery_date', optional($order->expected_delivery_date)->toDateString())" />
            </div>
            <x-textarea name="delivery_terms" label="Cadence de livraison" rows="2" :value="old('delivery_terms', $order->delivery_terms)" class="mt-3" />
        </x-card>

        @if ($order->status !== 'draft')
            <x-card title="Motif de la modification" description="Obligatoire pour toute modification après envoi.">
                <x-textarea name="modification_motif" required rows="2" />
            </x-card>
        @endif

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f05.show', $order)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
