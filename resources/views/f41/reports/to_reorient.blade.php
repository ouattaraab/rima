@extends('layouts.app')

@section('title', 'F41 - Lignes à réorienter')
@section('header', 'Lignes d\'acquisition à réorienter')

@section('content')
<div>
    <x-page-header title="§État 5 — Lignes à réorienter"
                   :description="$rows->count() . ' offre(s) F04 retenue(s) sur modèle inactif, non commandée(s)'" />

    @if($rows->count() > 0)
        <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-[12px] text-amber-800 mb-4">
            RG-F41-12 : ces offres doivent être repositionnées sur un modèle actif avant émission de la commande F05.
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Sourcing F04</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Modèle (inactif)</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Désactivé le</th>
                    <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Prix retenu HT</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $r)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $r->sourcing_number ?? substr($r->sourcing_id, 0, 8) }}</td>
                    <td class="px-4 py-2 text-[13px] text-slate-700">
                        <span class="font-mono text-[12px] text-rose-600">{{ $r->model_code }}</span>
                        <div class="text-[12px] text-slate-500">{{ $r->brand }} {{ $r->model }} {{ $r->version }}</div>
                    </td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $r->inactivated_at ? \Carbon\Carbon::parse($r->inactivated_at)->format('d/m/Y') : '—' }}</td>
                    <td class="px-4 py-2 text-right text-[13px] text-slate-900">{{ number_format($r->price_ht, 0, ',', ' ') }} FCFA</td>
                    <td class="px-4 py-2 text-[12px]">
                        <a href="{{ url('/f04/' . $r->sourcing_id) }}" class="text-indigo-600 hover:underline">Voir F04</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucune ligne à réorienter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
