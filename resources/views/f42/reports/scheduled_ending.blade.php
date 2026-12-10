@extends('layouts.app')

@section('title', 'F42 - Programmées & fin d\'effet')
@section('header', 'Valeurs programmées et arrivant en fin d\'effet')

@section('content')
<div>
    <x-page-header title="§État 4 — Programmées & fin d'effet proche"
                   :description="'Horizon : ' . $horizonDays . ' jours'">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <label class="text-[12px] text-slate-500">Horizon (j) :</label>
                <input type="number" name="horizon_days" value="{{ $horizonDays }}" min="7" max="365" onchange="this.form.submit()" class="w-20 rounded-lg border-slate-200 text-[13px]">
            </form>
        </x-slot>
    </x-page-header>

    <h3 class="text-[13px] font-semibold text-slate-900 mb-2">Programmées ({{ $scheduled->count() }})</h3>
    <div class="overflow-x-auto mb-6">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Référentiel</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Entrée en vigueur prévue</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Propriétaire</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($scheduled as $v)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 text-[12px] text-slate-700">{{ optional($v->referential)->code }}</td>
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $v->code }}</td>
                    <td class="px-4 py-2 text-[12px] text-amber-600 font-medium">{{ $v->effective_from?->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ $v->owner_metier }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucune valeur programmée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="text-[13px] font-semibold text-slate-900 mb-2">Fin d'effet dans ≤ {{ $horizonDays }} jours ({{ $endingSoon->count() }})</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Référentiel</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Fin d'effet</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Version suivante</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($endingSoon as $v)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 text-[12px] text-slate-700">{{ optional($v->referential)->code }}</td>
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $v->code }}</td>
                    <td class="px-4 py-2 text-[12px] text-rose-500 font-medium">{{ $v->effective_to?->format('d/m/Y') }}</td>
                    <td class="px-4 py-2">
                        @if($v->has_next)
                            <span class="text-[12px] text-emerald-600">✓ programmée</span>
                        @else
                            <span class="text-[12px] text-rose-600 font-medium">⚠ aucune (CT-F42-12)</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucune fin d'effet dans l'horizon.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
