@extends('layouts.app')

@section('title', 'Envoyer ' . $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-page-header title="Envoyer la commande {{ $order->order_number }}" description="Confirmation de l'envoi au concessionnaire." back="{{ route('f05.show', $order) }}" />

    <div class="mb-5 border-l-4 border-sky-500 bg-sky-50/40 p-3 text-[13px] text-slate-700">
        La commande comporte <strong>{{ $order->lines->count() }} ligne(s)</strong> pour un total TTC de
        <strong>{{ number_format((float) $order->total_amount_ttc, 0, ',', ' ') }} FCFA</strong>.<br>
        N'oubliez pas d'uploader le PDF signé après signature manuscrite — RG-F05-07.
    </div>

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f05.send', $order) }}" class="p-6 space-y-5">
        @csrf
        <x-input name="sent_date" label="Date d'envoi" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />

        <div class="flex items-center justify-end gap-3 pt-3">
            <x-btn variant="secondary" href="{{ route('f05.show', $order) }}">Annuler</x-btn>
            <x-btn type="submit" icon="mail-01">Confirmer l'envoi</x-btn>
        </div>
    </form>
</div>
@endsection
