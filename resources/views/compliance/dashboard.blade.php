@extends('layouts.app')

@section('title', 'Conformite')
@section('header', 'Conformite')

@section('content')
<div class="space-y-5">

    {{-- Stats rapides --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-0 mb-2">
        <div class="p-5">
            <p class="text-3xl font-bold text-red-600">{{ number_format($alertsSummary['critical'] ?? 0) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Alertes critiques</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-amber-600">{{ number_format($alertsSummary['warnings'] ?? 0) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Avertissements</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-slate-900">{{ number_format($alertsSummary['unpaid_fines'] ?? 0, 0, ',', ' ') }} <span class="text-lg">F</span></p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Amendes impayees</p>
        </div>
        <div class="p-5 border-l border-dashed border-slate-200">
            <p class="text-3xl font-bold text-slate-900">{{ number_format($alertsSummary['due_this_month'] ?? 0) }}</p>
            <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">Echeances ce mois</p>
        </div>
    </div>

    {{-- Liens rapides --}}
    <div class="flex flex-col sm:flex-row sm:items-center gap-2 border-t border-dashed border-slate-200 pt-4">
        <a href="{{ route('compliance.alerts') }}" class="inline-flex items-center gap-2 px-5 h-10 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
            Voir les alertes
        </a>
        <a href="{{ route('compliance.violations') }}" class="inline-flex items-center gap-2 px-4 h-10 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            Voir les amendes
        </a>
        <a href="{{ route('compliance.stats') }}" class="inline-flex items-center gap-2 px-4 h-10 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
            Statistiques
        </a>
        <a href="{{ route('reports.compliance') }}" class="inline-flex items-center gap-2 px-4 h-10 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
            Rapport conformite
        </a>
    </div>

    {{-- Alertes urgentes --}}
    <div class="border-t border-dashed border-slate-200 pt-5">
        <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Alertes urgentes</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead>
                    <tr class="bg-slate-50/50">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Vehicule</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Echeance</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Jours restants</th>
                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Severite</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($criticalAlerts as $alert)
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
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-12 text-center text-slate-400 text-[13px]">Aucune alerte urgente.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dernieres amendes impayees --}}
    <div class="border-t border-dashed border-slate-200 pt-5">
        <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Dernieres amendes impayees</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead>
                    <tr class="bg-slate-50/50">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Ref</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Vehicule</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Montant</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Date limite</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($unpaidViolations as $violation)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-4 py-3 text-[13px] font-medium text-slate-900 whitespace-nowrap">
                            <a href="{{ route('compliance.violations.show', $violation->id) }}" class="text-[#1B4F72] hover:underline">{{ $violation->reference }}</a>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="text-[13px] font-medium text-slate-900">{{ $violation->vehicle->registration_number ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $violation->type_label }}</td>
                        <td class="px-4 py-3 text-[13px] text-slate-700 text-right whitespace-nowrap font-medium">{{ number_format($violation->fine_amount, 0, ',', ' ') }} F</td>
                        <td class="px-4 py-3 text-[13px] whitespace-nowrap {{ $violation->isOverdue() ? 'text-red-600 font-medium' : 'text-slate-700' }}">{{ $violation->due_date?->format('d/m/Y') ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-12 text-center text-slate-400 text-[13px]">Aucune amende impayee.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
