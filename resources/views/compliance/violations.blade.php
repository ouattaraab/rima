@extends('layouts.app')

@section('title', 'Amendes & Infractions')
@section('header', 'Amendes & Infractions')

@section('content')
<div class="space-y-5">
    <div class="mb-4">
        <a href="{{ route('compliance.dashboard') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-500 hover:text-[#1B4F72] transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Retour au tableau de bord
        </a>
    </div>

    {{-- Stats rapides --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-0 mb-2">
        <div class="p-5">
            <p class="text-3xl font-bold text-slate-900">{{ number_format($quickStats['total'] ?? 0) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Total amendes</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-[#1B4F72]">{{ number_format($quickStats['total_amount'] ?? 0, 0, ',', ' ') }} <span class="text-lg">F</span></p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Montant total</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-red-600">{{ number_format($quickStats['unpaid_amount'] ?? 0, 0, ',', ' ') }} <span class="text-lg">F</span></p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Montant impaye</p>
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-dashed border-slate-200 pt-4">
        <p class="text-[13px] text-slate-500">
            <span class="font-semibold text-slate-900">{{ $violations->total() }}</span> infraction(s)
        </p>
        <div class="flex items-center gap-2">
            @can('conformite.create')
            <a href="{{ route('compliance.violations.create') }}" class="inline-flex items-center gap-2 px-5 h-10 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Nouvelle amende
            </a>
            @endcan
            <a href="{{ route('compliance.violations.export') }}?{{ request()->getQueryString() }}" class="inline-flex items-center gap-2 px-4 h-10 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Exporter
            </a>
        </div>
    </div>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('compliance.violations') }}" class="border-b border-slate-200 pb-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Recherche</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Immatriculation, reference..."
                       class="filter-input block w-full">
            </div>
            <div class="w-44">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Type</label>
                <select name="type" class="filter-input block w-full">
                    <option value="">Tous</option>
                    @foreach(\App\Domain\Compliance\Models\Violation::TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(request('type') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Paiement</label>
                <select name="payment_status" class="filter-input block w-full">
                    <option value="">Tous</option>
                    @foreach(\App\Domain\Compliance\Models\Violation::PAYMENT_STATUSES as $val => $label)
                        <option value="{{ $val }}" @selected(request('payment_status') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Du</label>
                <input type="date" name="from" value="{{ request('from') }}" class="filter-input block w-full">
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Au</label>
                <input type="date" name="to" value="{{ request('to') }}" class="filter-input block w-full">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-[#2DB56B] hover:bg-[#2AAE64] text-white text-[13px] font-medium h-10 px-5 transition-colors">Filtrer</button>
                @if(request()->hasAny(['search', 'type', 'payment_status', 'from', 'to']))
                    <a href="{{ route('compliance.violations') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline transition-colors self-center">Reinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    {{-- Tableau --}}
    <div class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead>
                    <tr class="bg-slate-50/50">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Ref</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Vehicule</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Conducteur</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Montant</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Paye</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Statut paiement</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Statut</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($violations as $violation)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-4 py-3 text-[13px] font-medium text-slate-900 whitespace-nowrap">{{ $violation->reference }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 whitespace-nowrap">{{ $violation->violation_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="text-[13px] font-medium text-slate-900">{{ $violation->vehicle->registration_number ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $violation->vehicle->brand ?? '' }} {{ $violation->vehicle->model ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $violation->driver->full_name ?? '-' }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $violation->type_label }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 text-right whitespace-nowrap font-medium">{{ number_format($violation->fine_amount, 0, ',', ' ') }} F</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 text-right whitespace-nowrap">{{ number_format($violation->paid_amount ?? 0, 0, ',', ' ') }} F</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">{!! $violation->payment_status_badge !!}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">{!! $violation->status_badge !!}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('compliance.violations.show', $violation->id) }}" class="text-[#1B4F72] hover:text-[#2E86C1] text-[13px] font-medium">Voir</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-4 py-12 text-center text-slate-400 text-[13px]">
                            Aucune infraction trouvee.
                            @can('conformite.create')
                            <a href="{{ route('compliance.violations.create') }}" class="text-[#1B4F72] hover:underline ml-1">Creer une amende</a>
                            @endcan
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($violations->hasPages())
    <div class="flex justify-center">
        {{ $violations->links() }}
    </div>
    @endif
</div>
@endsection
