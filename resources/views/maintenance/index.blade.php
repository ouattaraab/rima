@extends('layouts.app')

@section('title', 'Maintenance')
@section('header', 'Maintenance')

@section('content')
<div class="space-y-5">

    {{-- Stats rapides - style dashboard --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-0 mb-2">
        <div class="p-5">
            <p class="text-3xl font-bold text-slate-900">{{ number_format($quickStats['total_month']) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Total interventions</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-blue-600">{{ number_format($quickStats['in_progress']) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">En cours</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-slate-900">{{ number_format($quickStats['cost_month'], 0, ',', ' ') }} <span class="text-lg">F</span></p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Cout total mois</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-amber-600">{{ $quickStats['avg_duration'] }} <span class="text-lg">j</span></p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Duree moyenne</p>
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-dashed border-slate-200 pt-4">
        <p class="text-[13px] text-slate-500">
            <span class="font-semibold text-slate-900">{{ $orders->total() }}</span> intervention(s)
        </p>
        <div class="flex items-center gap-2">
            @can('maintenance.create')
            <a href="{{ route('maintenance.create') }}" class="inline-flex items-center gap-2 px-5 h-10 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Nouveau bon
            </a>
            @endcan
            <a href="{{ route('maintenance.export') }}?{{ request()->getQueryString() }}" class="inline-flex items-center gap-2 px-4 h-10 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Exporter
            </a>
            <a href="{{ route('maintenance.stats') }}" class="inline-flex items-center gap-2 px-4 h-10 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                Statistiques
            </a>
        </div>
    </div>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('maintenance.index') }}" class="border-b border-slate-200 pb-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Recherche</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Reference, vehicule..."
                       class="filter-input block w-full">
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Statut</label>
                <select name="status" class="filter-input block w-full">
                    <option value="">Tous</option>
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::STATUSES as $val => $label)
                        <option value="{{ $val }}" @selected(request('status') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Type</label>
                <select name="type" class="filter-input block w-full">
                    <option value="">Tous</option>
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(request('type') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Priorite</label>
                <select name="priority" class="filter-input block w-full">
                    <option value="">Toutes</option>
                    @foreach(\App\Domain\Maintenance\Models\MaintenanceOrder::PRIORITIES as $val => $label)
                        <option value="{{ $val }}" @selected(request('priority') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-40">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Garage</label>
                <select name="garage_id" class="filter-input block w-full">
                    <option value="">Tous</option>
                    @foreach($garages as $garage)
                        <option value="{{ $garage->id }}" @selected(request('garage_id') == $garage->id)>{{ $garage->name }}</option>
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
                @if(request()->hasAny(['search', 'status', 'type', 'priority', 'garage_id', 'from', 'to']))
                    <a href="{{ route('maintenance.index') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline transition-colors self-center">Reinitialiser</a>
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
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Categorie</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Garage</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Priorite</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Cout</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Statut</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-4 py-3 text-[13px] font-medium text-slate-900 whitespace-nowrap">{{ $order->reference }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 whitespace-nowrap">{{ $order->entry_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="text-[13px] font-medium text-slate-900">{{ $order->vehicle->registration_number ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $order->vehicle->brand ?? '' }} {{ $order->vehicle->model ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $order->type_label }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $order->category_label }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $order->garage->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">{!! $order->priority_badge !!}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 text-right whitespace-nowrap font-medium">{{ $order->actual_cost ? number_format($order->actual_cost, 0, ',', ' ') . ' F' : '-' }}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">{!! $order->status_badge !!}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('maintenance.show', $order->id) }}" class="text-[#1B4F72] hover:text-[#2E86C1] text-[13px] font-medium">Voir</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-4 py-12 text-center text-slate-400 text-[13px]">
                            Aucune intervention trouvee.
                            @can('maintenance.create')
                            <a href="{{ route('maintenance.create') }}" class="text-[#1B4F72] hover:underline ml-1">Creer un bon</a>
                            @endcan
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($orders->hasPages())
    <div class="flex justify-center">
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection
