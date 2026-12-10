@extends('layouts.app')

@section('title', 'Modifier ' . $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Modifier {{ $order->order_number }}" description="Mise à jour du financement et des conditions de livraison." back="{{ route('f05.show', $order) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f05.update', $order) }}" class="space-y-0">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Financement</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Mode de paiement de la commande.</p>
            </div>
            <div class="lg:col-span-2">
                <x-select name="financing_mode" label="Mode de financement">
                    <option value="funds_own" @selected($order->financing_mode === 'funds_own')>Fonds propres</option>
                    <option value="credit_bail" @selected($order->financing_mode === 'credit_bail')>Crédit-bail</option>
                </x-select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Livraison</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Date souhaitée et cadence.</p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <x-input name="expected_delivery_date" label="Date de livraison souhaitée" type="date" :value="optional($order->expected_delivery_date)->toDateString()" />
                <x-textarea name="delivery_terms" label="Cadence de livraison" rows="3" :value="$order->delivery_terms" />
            </div>
        </div>

        @if ($order->status !== 'draft')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-rose-700">Motif de la modification</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">RG-F05-04 : requis pour toute modification après envoi.</p>
                </div>
                <div class="lg:col-span-2">
                    <x-textarea name="modification_motif" required rows="2" />
                </div>
            </div>
        @endif

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f05.show', $order) }}">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
@endsection
