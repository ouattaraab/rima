@extends('layouts.app')

@section('title', 'F41 - Modèles inactifs au parc')
@section('header', 'Modèles inactifs encore rattachés au parc')

@section('content')
<div>
    <x-page-header title="§État 4 — Inactifs encore au parc"
                   :description="$rows->count() . ' modèle(s) inactif(s)'"
                   description-suffix="À suivre en renouvellement F02 / F03." />

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Marque / Modèle / Version</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Désactivé le</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Motif</th>
                    <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Véhicules rattachés</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $r)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $r->code }}</td>
                    <td class="px-4 py-2 text-[13px] text-slate-700">{{ $r->brand }} {{ $r->model }} <span class="text-slate-400">{{ $r->version }}</span></td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $r->inactivated_at ? \Carbon\Carbon::parse($r->inactivated_at)->format('d/m/Y') : '—' }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500 max-w-[300px] truncate">{{ $r->inactivation_motif }}</td>
                    <td class="px-4 py-2 text-right">
                        @if($r->vehicle_count > 0)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 text-amber-700 text-[12px] font-medium px-2 py-0.5">{{ $r->vehicle_count }} véhicule(s)</span>
                        @else
                            <span class="text-[12px] text-slate-400">0</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucun modèle inactif présent au parc.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
