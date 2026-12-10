@extends('layouts.app')

@section('title', 'Alertes de conformite')
@section('header', 'Alertes de conformite')

@section('content')
<div class="space-y-5">
    <div class="mb-4">
        <a href="{{ route('compliance.dashboard') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-500 hover:text-[#1B4F72] transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Retour au tableau de bord
        </a>
    </div>

    {{-- Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-dashed border-slate-200 pt-4">
        <p class="text-[13px] text-slate-500">
            <span class="font-semibold text-slate-900">{{ $alerts->total() }}</span> alerte(s)
        </p>
        <div class="flex items-center gap-2">
            @can('conformite.update')
            <form method="POST" action="{{ route('compliance.alerts') }}" class="inline">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-5 h-10 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182"/></svg>
                    Generer alertes
                </button>
            </form>
            @endcan
        </div>
    </div>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('compliance.alerts') }}" class="border-b border-slate-200 pb-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-48">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Type d'alerte</label>
                <select name="alert_type" class="filter-input block w-full">
                    <option value="">Tous</option>
                    @foreach(\App\Domain\Compliance\Models\ComplianceAlert::ALERT_TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(request('alert_type') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-40">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Severite</label>
                <select name="severity" class="filter-input block w-full">
                    <option value="">Toutes</option>
                    @foreach(\App\Domain\Compliance\Models\ComplianceAlert::SEVERITIES as $val => $label)
                        <option value="{{ $val }}" @selected(request('severity') == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label class="block text-[11px] font-medium text-slate-500 uppercase mb-1">Resolu</label>
                <select name="resolved" class="filter-input block w-full">
                    <option value="">Tous</option>
                    <option value="yes" @selected(request('resolved') == 'yes')>Oui</option>
                    <option value="no" @selected(request('resolved') == 'no')>Non</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-[#2DB56B] hover:bg-[#2AAE64] text-white text-[13px] font-medium h-10 px-5 transition-colors">Filtrer</button>
                @if(request()->hasAny(['alert_type', 'severity', 'resolved']))
                    <a href="{{ route('compliance.alerts') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline transition-colors self-center">Reinitialiser</a>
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
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Vehicule</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Type alerte</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Date echeance</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Jours restants</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Severite</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Statut</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($alerts as $alert)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="text-[13px] font-medium text-slate-900">{{ $alert->vehicle->registration_number ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $alert->vehicle->brand ?? '' }} {{ $alert->vehicle->model ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ \App\Domain\Compliance\Models\ComplianceAlert::ALERT_TYPES[$alert->alert_type] ?? $alert->alert_type }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 whitespace-nowrap">{{ $alert->expiry_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if(($alert->days_remaining ?? 0) < 0)
                                <span class="text-[13px] font-bold text-red-600">{{ $alert->days_remaining }} j</span>
                            @elseif(($alert->days_remaining ?? 0) < 30)
                                <span class="text-[13px] font-bold text-amber-600">{{ $alert->days_remaining }} j</span>
                            @else
                                <span class="text-[13px] font-bold text-emerald-600">{{ $alert->days_remaining }} j</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">{!! $alert->severity_badge !!}</td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($alert->is_resolved)
                                <span class="rounded-full inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Resolu</span>
                            @else
                                <span class="rounded-full inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-red-50 text-red-700 border border-red-200">Non resolu</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if(!$alert->is_resolved)
                                @can('conformite.update')
                                <form method="POST" action="{{ route('compliance.alerts.resolve', $alert->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-[#1B4F72] hover:text-[#2E86C1] text-[13px] font-medium">Resoudre</button>
                                </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-slate-400 text-[13px]">Aucune alerte trouvee.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($alerts->hasPages())
    <div class="flex justify-center">
        {{ $alerts->links() }}
    </div>
    @endif
</div>
@endsection
