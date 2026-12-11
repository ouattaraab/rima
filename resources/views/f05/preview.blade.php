@extends('layouts.app')

@section('title', 'Aperçu ' . $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header :title="'Aperçu — ' . $order->order_number . ' v' . $versionNumber" description="Prévisualisation de la lettre de commande (PDF et Word)." :back="route('f05.show', $order)" />

    <div class="prima-card p-3">
    <div class="rounded-md bg-white p-6 sm:p-10 overflow-x-auto" style="min-height:800px">
        <div class="flex items-start justify-between mb-8">
            <div>
                <div class="text-lg font-bold text-slate-900">SODECI</div>
                <div class="text-[13px] text-slate-500">Direction Logistique Approvisionnement</div>
            </div>
            <div class="text-right text-[13px]">
                <div class="text-slate-700">Abidjan, le {{ $issuedAt }}</div>
                <div class="font-medium text-slate-900">Référence : {{ $order->order_number }}</div>
                <div class="text-[11px] text-slate-500">Version {{ $versionNumber }}</div>
            </div>
        </div>

        <h2 class="text-center text-xl font-bold text-slate-900 mb-8 tracking-wide">LETTRE DE COMMANDE</h2>

        <div class="mb-6 text-[13px] text-slate-700">
            <div><strong>À :</strong> Concessionnaire {{ $order->dealer_id }}</div>
        </div>

        <div class="mb-6 text-[13px] text-slate-700">
            <strong>Objet :</strong> Commande de véhicules — programme {{ now()->format('Y') }}
        </div>

        <p class="mb-4 text-[13px] text-slate-700">Par la présente, nous confirmons notre commande portant sur les véhicules suivants :</p>

        <table class="min-w-full border border-slate-300 text-[13px] mb-6">
            <thead class="bg-slate-50">
                <tr>
                    <th class="border border-slate-300 px-3 py-2 text-left text-[12px] font-semibold text-slate-900">N°</th>
                    <th class="border border-slate-300 px-3 py-2 text-left text-[12px] font-semibold text-slate-900">Code modèle</th>
                    <th class="border border-slate-300 px-3 py-2 text-right text-[12px] font-semibold text-slate-900">Qté</th>
                    <th class="border border-slate-300 px-3 py-2 text-right text-[12px] font-semibold text-slate-900">PU HT (FCFA)</th>
                    <th class="border border-slate-300 px-3 py-2 text-right text-[12px] font-semibold text-slate-900">Total HT (FCFA)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->lines as $i => $line)
                <tr>
                    <td class="border border-slate-300 px-3 py-2 text-slate-700">{{ $i + 1 }}</td>
                    <td class="border border-slate-300 px-3 py-2 font-mono text-slate-700">{{ $line->model_code }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right text-slate-700">{{ $line->quantity }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right text-slate-700">{{ number_format((float) $line->retained_price, 0, ',', ' ') }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right text-slate-700">{{ number_format((float) $line->retained_price * (int) $line->quantity, 0, ',', ' ') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="ml-auto w-72 mb-6 text-[13px]">
            @php $ht = (float) $order->total_amount_ht; $ttc = (float) $order->total_amount_ttc; @endphp
            <div class="flex justify-between text-slate-700"><span>Total HT :</span><strong class="text-slate-900">{{ number_format($ht, 0, ',', ' ') }} FCFA</strong></div>
            <div class="flex justify-between text-slate-700"><span>TVA {{ $tvaPercent }} % :</span><span>{{ number_format($ttc - $ht, 0, ',', ' ') }} FCFA</span></div>
            <div class="flex justify-between border-t border-slate-300 pt-1 mt-1 text-slate-900"><span>Total TTC :</span><strong>{{ number_format($ttc, 0, ',', ' ') }} FCFA</strong></div>
        </div>

        @if ($order->delivery_terms)
            <p class="mb-2 text-[13px] text-slate-700"><strong>Cadence de livraison :</strong> {{ $order->delivery_terms }}</p>
        @endif
        @if ($order->expected_delivery_date)
            <p class="mb-2 text-[13px] text-slate-700"><strong>Date de livraison souhaitée :</strong> {{ $order->expected_delivery_date->format('d/m/Y') }}</p>
        @endif
        <p class="mb-6 text-[13px] text-slate-700"><strong>Modalités de paiement :</strong> {{ $order->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}</p>

        <div class="grid grid-cols-2 gap-8 mt-16">
            <div class="text-[13px]">
                <strong class="text-slate-900">Pour SODECI,</strong>
                <div class="mt-16 border-t border-slate-400 pt-1 text-slate-600">Nom et signature</div>
            </div>
            <div class="text-[13px]">
                <strong class="text-slate-900">Date et visa :</strong>
                <div class="mt-16 border-t border-slate-400 pt-1 text-slate-600">Visa du responsable</div>
            </div>
        </div>
    </div>

    </div>

    <p class="text-[11px] text-slate-500 text-center mt-3">Modèle de lettre provisoire, à valider par le client.</p>
</div>
</div>
@endsection
