@extends('layouts.app')
@section('title', 'Délais de livraison')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Délais de livraison" description="Temps écoulé entre l’envoi de la commande et la livraison." :back="route('f07.index')" />

<x-filters :keys="['from','to']">
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Du <input type="date" name="from" value="{{ $from }}"></label>
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Au <input type="date" name="to" value="{{ $to }}"></label>
</x-filters>

<x-stat-grid :cols="4" class="mb-4">
    <x-kpi label="Délai moyen" :value="($globalAvg ? round($globalAvg) : 0).' j'" icon="clock-01" />
    <x-kpi label="Minimum" :value="($globalMin ? round($globalMin) : 0).' j'" tone="success" />
    <x-kpi label="Maximum" :value="($globalMax ? round($globalMax) : 0).' j'" tone="warning" />
    <x-kpi label="Commandes analysées" :value="$rows->count()" />
</x-stat-grid>

@if($rows->isEmpty())
    <x-empty-state title="Aucune livraison à analyser" description="Aucune commande livrée sur la période choisie." icon="clock-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Commande</th><th>Envoyée le</th><th>1<sup>re</sup> livraison</th><th>Dernière livraison</th><th class="num">Livraisons</th><th class="num">Délai moyen</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td class="font-mono">{{ $r->order_number }}</td>
                    <td>{{ $r->sent_date ? \Carbon\Carbon::parse($r->sent_date)->format('d/m/Y') : '—' }}</td>
                    <td>{{ \Carbon\Carbon::parse($r->first_delivery)->format('d/m/Y') }}</td>
                    <td>{{ \Carbon\Carbon::parse($r->last_delivery)->format('d/m/Y') }}</td>
                    <td class="num">{{ $r->deliveries_count }}</td>
                    <td class="num font-semibold">{{ round($r->avg_days) }} jours</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
