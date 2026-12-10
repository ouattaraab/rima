@extends('layouts.app')

@section('title', 'Accusé de réception')
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-page-header title="Accusé de réception — {{ $order->order_number }}" description="Enregistrement de l'accusé reçu du concessionnaire." back="{{ route('f05.show', $order) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f05.ack', $order) }}" enctype="multipart/form-data" class="p-6 space-y-5">
        @csrf
        <x-input name="ack_received_date" label="Date de réception de l'accusé" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />

        <div>
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Scan de l'accusé (PDF ou image)</label>
            <input type="file" name="ack_attachment" accept=".pdf,.png,.jpg,.jpeg"
                   class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
        </div>

        <x-textarea name="notes" label="Notes" rows="3" />

        <div class="flex items-center justify-end gap-3 pt-3">
            <x-btn variant="secondary" href="{{ route('f05.show', $order) }}">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Enregistrer l'accusé</x-btn>
        </div>
    </form>
</div>
@endsection
