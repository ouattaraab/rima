@extends('layouts.app')

@section('title', 'Envoyer ' . $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header :title="'Envoyer la commande ' . $order->order_number" description="Enregistrement de l'envoi au concessionnaire." :back="route('f05.show', $order)" />

    <div class="space-y-4">
        <x-alert type="info">
            La commande comporte <strong>{{ $order->lines->count() }} ligne(s)</strong> pour un total TTC de
            <strong>{{ number_format((float) $order->total_amount_ttc, 0, ',', ' ') }} FCFA</strong>.
            La version signée de la lettre doit être jointe avant l'envoi.
        </x-alert>

        @if ($errors->any())
            <x-alert type="danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
        @endif

        <form method="POST" action="{{ route('f05.send', $order) }}" class="space-y-4"
              data-confirm="La commande passera au statut « Envoyée » et ne pourra plus revenir en brouillon." data-confirm-title="Enregistrer l'envoi ?" data-confirm-label="Confirmer l'envoi">
            @csrf
            <x-card>
                <x-input name="sent_date" label="Date d'envoi" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />
            </x-card>
            <div class="flex items-center justify-end gap-2">
                <x-btn variant="outline" :href="route('f05.show', $order)">Annuler</x-btn>
                <x-btn type="submit" icon="mail-01">Confirmer l'envoi</x-btn>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
