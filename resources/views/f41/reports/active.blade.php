@extends('layouts.app')

@section('title', 'F41 - Grille en vigueur')
@section('header', 'Grille en vigueur par catégorie / usage')

@section('content')
<div>
    <x-page-header title="§État 1 — Grille en vigueur"
                   :description="$grid ? 'Grille ' . $grid->version . ' validée le ' . optional($grid->validated_at)->format('d/m/Y') : 'Aucune grille validée'">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <label class="text-[12px] text-slate-500">Grouper par :</label>
                <select name="group_by" onchange="this.form.submit()" class="rounded-lg border-slate-200 text-[13px]">
                    <option value="category_code" @selected($groupBy==='category_code')>Catégorie</option>
                    <option value="usage" @selected($groupBy==='usage')>Usage</option>
                    <option value="nature" @selected($groupBy==='nature')>Nature</option>
                </select>
                <a href="{{ route('f41.index') }}" class="text-[12px] text-slate-500 hover:text-slate-700">Retour</a>
            </form>
        </x-slot>
    </x-page-header>

    @if(!$grid)
        <div class="rounded-lg bg-amber-50 border border-amber-200 p-4 text-amber-800 text-sm">Aucune grille validée pour l'instant.</div>
    @else
        @foreach($byGroup as $groupKey => $groupModels)
            <div class="mb-6">
                <div class="flex items-baseline gap-3 mb-2">
                    <h3 class="text-[14px] font-semibold text-slate-900">{{ $groupKey ?: 'Non défini' }}</h3>
                    <span class="text-[11px] text-slate-400">{{ $groupModels->count() }} modèle(s)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/50">
                            <tr>
                                <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code</th>
                                <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Marque / Modèle</th>
                                <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Version</th>
                                <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Prix réf.</th>
                                <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Date prix</th>
                                <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Garantie</th>
                                <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Délai (sem)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($groupModels as $m)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $m->code }}</td>
                                <td class="px-4 py-2 text-[13px] text-slate-700">{{ $m->brand }} {{ $m->model }}</td>
                                <td class="px-4 py-2 text-[12px] text-slate-500">{{ $m->version ?: '—' }}</td>
                                <td class="px-4 py-2 text-right text-[13px] text-slate-900">{{ number_format($m->reference_price, 0, ',', ' ') }} FCFA</td>
                                <td class="px-4 py-2 text-[12px] text-slate-500">{{ optional($m->price_date)->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-4 py-2 text-right text-[12px] text-slate-500">{{ $m->warranty_duration_months }} mois / {{ number_format($m->warranty_km, 0, ',', ' ') }} km</td>
                                <td class="px-4 py-2 text-right text-[13px] text-slate-700">{{ $m->delivery_lead_weeks ?: '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
