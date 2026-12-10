@extends('layouts.app')

@section('title', 'Renouvellements avant échéance')
@section('header', 'Renouvellements avant échéance')

@section('content')
<x-page-header
    title="Renouvellements avant échéance"
    description="État des demandes de renouvellement anticipé (RG-F02-06) : motif, décision DCGFL et date.">
    <x-slot name="actions">
        <x-btn variant="secondary" size="sm" :href="route('f02.index')">Retour F02</x-btn>
    </x-slot>
</x-page-header>

<div class="border border-slate-200 bg-white">
    <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
        <p class="text-[13px] font-semibold text-slate-900">
            Demandes anticipées ({{ $items->total() }})
        </p>
        <form method="GET" class="flex items-center gap-2">
            <select name="state" class="filter-input text-[12px]">
                <option value="">Tous les états</option>
                @foreach(['draft','submitted','validated','complement_requested','reported','rejected'] as $s)
                    <option value="{{ $s }}" @selected($state === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <x-btn type="submit" size="sm">Filtrer</x-btn>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-[12px]">
            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wide">
                <tr>
                    <th class="px-4 py-2 text-left">N° demande</th>
                    <th class="px-4 py-2 text-left">Code équip.</th>
                    <th class="px-4 py-2 text-left">Immo DBCG</th>
                    <th class="px-4 py-2 text-left">Immo DFC</th>
                    <th class="px-4 py-2 text-left">Immat.</th>
                    <th class="px-4 py-2 text-left">Modèle</th>
                    <th class="px-4 py-2 text-left">Direction</th>
                    <th class="px-4 py-2 text-left">Bénéficiaire</th>
                    <th class="px-4 py-2 text-left">MAD</th>
                    <th class="px-4 py-2 text-left">Contrat</th>
                    <th class="px-4 py-2 text-left">Échéance</th>
                    <th class="px-4 py-2 text-left">État</th>
                    <th class="px-4 py-2 text-left">Motif</th>
                    <th class="px-4 py-2 text-left">Décision DCGFL</th>
                    <th class="px-4 py-2 text-left">Date décision</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    @php
                        $v = $item->replacedVehicle;
                        $mad = $v?->commissioning_date ?? $v?->provision_date;
                        $decision = null;
                        $decisionDate = null;
                        if ($item->dcgfl_decision_date) {
                            $decision = 'Validée';
                            $decisionDate = $item->dcgfl_decision_date;
                        } elseif ($item->state === 'rejected') {
                            $decision = 'Rejetée';
                            $decisionDate = $item->dbcg_decision_date;
                        } elseif ($item->state === 'submitted') {
                            $decision = 'En attente';
                        }
                    @endphp
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-4 py-2 font-medium text-slate-900">{{ $item->request_number }}</td>
                        <td class="px-4 py-2">{{ $v?->code_equipement ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $v?->code_immo_dbcg ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $v?->code_immo_dfc ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $v?->registration_number ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $v ? trim($v->brand . ' ' . $v->model) : '—' }}</td>
                        <td class="px-4 py-2">{{ $item->requesting_direction ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $item->beneficiary_pool ? 'Pool' : ($item->beneficiary_matricule ?? '—') }}</td>
                        <td class="px-4 py-2">{{ $mad ? \Carbon\Carbon::parse($mad)->format('d/m/Y') : '—' }}</td>
                        <td class="px-4 py-2">{{ $v?->contract_type ?? '—' }}</td>
                        <td class="px-4 py-2">{{ optional($v?->theoretical_renewal_date)->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-2">
                            @php
                                $stateClass = match($item->state) {
                                    'submitted'            => 'bg-amber-100 text-amber-700',
                                    'validated'            => 'bg-emerald-100 text-emerald-700',
                                    'rejected'             => 'bg-rose-100 text-rose-700',
                                    'complement_requested' => 'bg-blue-100 text-blue-700',
                                    'reported'             => 'bg-slate-100 text-slate-600',
                                    default                => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium {{ $stateClass }}">
                                {{ ucfirst($item->state) }}
                            </span>
                        </td>
                        <td class="px-4 py-2 max-w-[240px] truncate" title="{{ $item->motif }}">{{ $item->motif }}</td>
                        <td class="px-4 py-2">{{ $decision ?? '—' }}</td>
                        <td class="px-4 py-2">{{ $decisionDate ? \Carbon\Carbon::parse($decisionDate)->format('d/m/Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="px-4 py-10 text-center text-slate-400 text-[12px]">
                            Aucune demande de renouvellement anticipé.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
        <div class="px-5 py-3 border-t border-slate-200">
            {{ $items->links() }}
        </div>
    @endif
</div>
@endsection
