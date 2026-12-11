@extends('layouts.app')

@section('title', 'Accusé de réception')
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header :title="'Accusé de réception — ' . $order->order_number" description="Accusé reçu du concessionnaire." :back="route('f05.show', $order)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f05.ack', $order) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <x-card>
            <div class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <x-input name="ack_received_date" label="Date de réception" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />
                    <x-form-field label="Copie de l'accusé (PDF ou image)" for="ack_attachment" required help="20 Mo maximum.">
                        <input type="file" id="ack_attachment" name="ack_attachment" accept=".pdf,.png,.jpg,.jpeg" required class="w-full text-[13px]">
                    </x-form-field>
                </div>
                <x-textarea name="notes" label="Notes" rows="2" />
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f05.show', $order)">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Enregistrer l'accusé</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
