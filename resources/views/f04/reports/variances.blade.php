@extends('layouts.app')

@section('title', 'Écarts prix & calendrier F04')
@section('header', 'Sourcing véhicules')

@section('content')
<x-page-header
    title="État des écarts (prix & calendrier)"
    description="CDC F04 §États et reporting : sourcings dont l'écart prix dépasse ±{{ $threshold }} % ou présentent un retard calendrier."
    back="{{ route('f04.index') }}">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" href="{{ route('f04.reports.variances.export', request()->query()) }}">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<form method="GET" action="{{ route('f04.reports.variances') }}" class="mb-6 flex items-end gap-3">
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Exercice</label>
        <select name="year" class="px-3 py-2 border border-slate-200 text-[13px] bg-white">
            <option value="">Tous</option>
            @foreach ($years as $y)
                <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
            @endforeach
        </select>
    </div>
    <x-btn type="submit" variant="secondary">Filtrer</x-btn>
</form>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
        <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-2 text-left">Ligne</th>
                <th class="px-4 py-2 text-left">Exercice</th>
                <th class="px-4 py-2 text-left">Modèle retenu</th>
                <th class="px-4 py-2 text-right">Budget FCFA</th>
                <th class="px-4 py-2 text-right">Retenu FCFA</th>
                <th class="px-4 py-2 text-right">Écart prix</th>
                <th class="px-4 py-2 text-right">Écart calendrier</th>
                <th class="px-4 py-2 text-left">Statut</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($sourcings as $s)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono text-slate-700">{{ $s->programLine?->equipment_code ?? '—' }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $s->programLine?->program?->exercise_year ?? '—' }}</td>
                    <td class="px-4 py-2 font-mono text-slate-600">{{ $s->proposed_model_code }}</td>
                    <td class="px-4 py-2 text-right text-slate-600">{{ number_format((float) ($s->programLine?->unit_budget ?? 0), 0, ',', ' ') }}</td>
                    <td class="px-4 py-2 text-right text-slate-700">{{ number_format((float) $s->retained_price, 0, ',', ' ') }}</td>
                    <td class="px-4 py-2 text-right">
                        @if (!is_null($s->budgetary_price_variance) && abs((float) $s->budgetary_price_variance) > $threshold)
                            <strong class="text-rose-600">{{ number_format((float) $s->budgetary_price_variance, 2) }}%</strong>
                        @elseif (!is_null($s->budgetary_price_variance))
                            <span class="text-slate-500">{{ number_format((float) $s->budgetary_price_variance, 2) }}%</span>
                        @else — @endif
                    </td>
                    <td class="px-4 py-2 text-right">
                        @if ($s->target_delivery_variance_days > 0)
                            <strong class="text-rose-600">+{{ $s->target_delivery_variance_days }} j</strong>
                        @else
                            <span class="text-slate-400">{{ $s->target_delivery_variance_days ?? '—' }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2">
                        @if ($s->status === 'validated')
                            <x-badge tone="brand">Validé</x-badge>
                        @else
                            <x-badge tone="warning">Brouillon</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right">
                        <a class="text-[12px] text-[#2DB56B] hover:underline" href="{{ route('f04.show', $s) }}">Ouvrir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="p-0"><x-empty-state title="Aucun écart" description="Aucun sourcing ne dépasse le seuil CDC. Tout va bien." icon="shield-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $sourcings->links() }}</div>
@endsection
