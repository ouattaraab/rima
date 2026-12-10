@extends('layouts.app')

@section('title', 'Quantités restant à commander')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header
    title="Quantités restant à commander vs programme"
    description="§États et reporting — lignes validées en F04 pour lesquelles aucune lettre de commande active n'a été générée."
    back="{{ route('f05.index') }}" />

<div class="p-5 mb-6 bg-slate-50/60 border border-slate-200">
    <x-section-title title="Totaux par exercice" />
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @forelse ($totals as $t)
            <div class="p-4 bg-white border border-slate-200">
                <div class="text-[11px] text-slate-400 uppercase tracking-wide">Exercice {{ $t->exercise_year }}</div>
                <div class="text-[22px] font-bold text-slate-900 mt-1">{{ $t->pending_count }} ligne(s)</div>
                <div class="text-[13px] text-slate-600 mt-1">{{ number_format((float) $t->pending_amount, 0, ',', ' ') }} FCFA</div>
            </div>
        @empty
            <div class="text-[13px] text-slate-500">Aucune ligne en attente de commande.</div>
        @endforelse
    </div>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
        <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-2 text-left">Code équipement</th>
                <th class="px-4 py-2 text-left">Exercice</th>
                <th class="px-4 py-2 text-right">Budget unitaire FCFA</th>
                <th class="px-4 py-2 text-right">Qté programmée</th>
                <th class="px-4 py-2 text-right">Qté validée F04</th>
                <th class="px-4 py-2 text-left">Date cible</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($pending as $pl)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono">{{ $pl->equipment_code }}</td>
                    <td class="px-4 py-2">{{ $pl->program?->exercise_year ?? '—' }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format((float) $pl->unit_budget, 0, ',', ' ') }}</td>
                    <td class="px-4 py-2 text-right">{{ $pl->quantity }}</td>
                    <td class="px-4 py-2 text-right">{{ $pl->sourcing?->validated_quantity ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($pl->desired_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2 text-right">
                        <a class="text-[12px] text-[#2DB56B] hover:underline" href="{{ route('f04.show', $pl->sourcing) }}">Sourcing</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-0"><x-empty-state title="Tout a été commandé" description="Toutes les lignes validées F04 ont déjà une lettre de commande active." icon="check-circle" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $pending->links() }}</div>
@endsection
