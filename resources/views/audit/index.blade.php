@extends('layouts.app')

@section('title', 'Journal d\'audit')
@section('header', 'Journal d\'audit')

@section('content')
<div>
    <x-page-header title="Journal d'audit"
                   description="Historique de toutes les actions effectuées dans le système.">
        <x-slot name="actions">
            <x-btn variant="secondary" icon="download-02"
                   :href="route('audit.export', request()->only(['action', 'entity_type', 'user_id', 'date_from', 'date_to', 'source']))">
                Exporter Excel
            </x-btn>
        </x-slot>
    </x-page-header>

    {{-- Filters --}}
    <form method="GET" action="{{ route('audit.index') }}" class="border-b border-slate-200 pb-4 mb-5">
        <div class="flex flex-wrap items-center gap-3">
            <select name="action" class="filter-input flex-1 min-w-0">
                <option value="">Action : Toutes</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ ucfirst($action) }}</option>
                @endforeach
            </select>
            <select name="entity_type" class="filter-input flex-1 min-w-0">
                <option value="">Entité : Toutes</option>
                @foreach($entityTypes as $type)
                    <option value="{{ $type }}" {{ request('entity_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="filter-input">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="filter-input">
            <select name="source" class="filter-input flex-1 min-w-0">
                <option value="">Source : Toutes</option>
                <option value="web" {{ request('source') === 'web' ? 'selected' : '' }}>Web</option>
                <option value="api" {{ request('source') === 'api' ? 'selected' : '' }}>Mobile (API)</option>
            </select>
            <x-btn type="submit">Filtrer</x-btn>
            @if(request()->hasAny(['action', 'entity_type', 'date_from', 'date_to', 'source']))
                <a href="{{ route('audit.index') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline transition-colors">Réinitialiser</a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Date</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Source</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Utilisateur</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Action</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Entité</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Détails</th>
                </tr>
            </thead>
            @if($logs->count())
                @foreach($logs as $log)
                <tbody x-data="{ expanded: false }" class="divide-y divide-slate-100">
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3 whitespace-nowrap">
                            <div class="text-[13px] text-slate-900">{{ $log->created_at->format('d/m/Y') }}</div>
                            <div class="text-[11px] text-slate-400">{{ $log->created_at->format('H:i:s') }}</div>
                        </td>
                        <td class="px-5 py-3 border-l border-slate-100">
                            @if($log->source === 'api')
                                <x-badge tone="info"><x-icon name="smart-phone-01" size="xs" class="mr-1" />Mobile</x-badge>
                            @elseif($log->source === 'web')
                                <x-badge tone="neutral"><x-icon name="computer" size="xs" class="mr-1" />Web</x-badge>
                            @else
                                <span class="text-[11px] text-slate-300">---</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 border-l border-slate-100">
                            <div class="text-[13px] font-medium text-slate-900">{{ $log->user->full_name ?? '---' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $log->user->role ?? '' }}</div>
                            <div class="text-[11px] text-slate-300 font-mono">{{ $log->ip_address }}</div>
                        </td>
                        <td class="px-5 py-3 border-l border-slate-100">
                            @php
                                $actionClass = match($log->action) {
                                    'login', 'logout' => 'text-sky-600',
                                    'create' => 'text-emerald-600',
                                    'update', 'update_financial' => 'text-amber-600',
                                    'delete' => 'text-rose-600',
                                    'validate_vehicle' => 'text-emerald-600',
                                    'reject_vehicle' => 'text-rose-600',
                                    default => 'text-slate-500',
                                };
                            @endphp
                            <span class="text-[13px] font-medium {{ $actionClass }}">{{ $log->action }}</span>
                        </td>
                        <td class="px-5 py-3 border-l border-slate-100">
                            <span class="text-[13px] font-medium text-slate-900">{{ $log->entity_type }}</span>
                            <span class="text-[11px] text-slate-400 block font-mono truncate max-w-[140px]" title="{{ $log->entity_id }}">{{ $log->entity_id }}</span>
                        </td>
                        <td class="px-5 py-3 border-l border-slate-100">
                            @if($log->request_body)
                                <button @click="expanded = !expanded" class="inline-flex items-center gap-1.5 text-[12px] text-slate-500 hover:text-slate-900 underline transition-colors">
                                    <svg :class="expanded && 'rotate-90'" class="w-3.5 h-3.5 transition-transform" fill="none" aria-hidden="true"><use href="{{ asset('assets/icons.svg') }}#i-arrow-right-01"></use></svg>
                                    <span x-text="expanded ? 'Masquer' : 'Voir les détails'"></span>
                                </button>
                            @else
                                <span class="text-[12px] text-slate-300">---</span>
                            @endif
                        </td>
                    </tr>
                    @if($log->request_body)
                    <tr x-show="expanded" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-cloak>
                        <td colspan="6" class="px-5 py-4 bg-slate-50/50">
                            <div class="max-w-4xl">
                                <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Données envoyées</p>
                                <div class="bg-white p-3 overflow-x-auto">
                                    <pre class="text-[12px] text-slate-600 whitespace-pre-wrap break-words font-mono">{{ json_encode($log->request_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endif
                </tbody>
                @endforeach
            @else
                <tbody>
                    <tr>
                        <td colspan="6" class="p-0">
                            <x-empty-state title="Aucune entrée trouvée"
                                           description="Modifiez vos filtres pour voir d'autres résultats"
                                           icon="justice-scale-01" />
                        </td>
                    </tr>
                </tbody>
            @endif
        </table>
    </div>

    @if($logs->hasPages())
    <div class="border-t border-slate-200 px-5 py-3">
        {{ $logs->withQueryString()->links() }}
    </div>
    @endif
</div>
@endsection
