@extends('layouts.app')

@section('title', 'Grille des modèles')
@section('header', 'Grille des modèles autorisés')

@section('content')
<div>
    <x-page-header title="Grille des modèles"
                   :description="$activeGrid
                       ? 'Version active : ' . $activeGrid->version . ' · ' . $grids->total() . ' version(s) au total'
                       : $grids->total() . ' version(s) de grille'">
        <x-slot name="actions">
            @can('grid.manage')
                <x-btn icon="plus-sign" :href="route('f41.create')">Nouvelle version de grille</x-btn>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Version</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Date d'effet</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Nb modèles</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Validée par</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($grids as $g)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 font-mono text-[13px] font-semibold text-slate-900">{{ $g->version }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($g->status === 'validated')
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-emerald-600">
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Validée
                            </span>
                        @elseif($g->status === 'revision')
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-amber-600">
                                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> En révision
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-slate-400">
                                <span class="w-1.5 h-1.5 bg-slate-300 rounded-full"></span> Archivée
                            </span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-500 border-l border-slate-100">{{ optional($g->effective_from)->format('d/m/Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] font-semibold text-slate-900 border-l border-slate-100">{{ $g->models_count }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-500 border-l border-slate-100">{{ optional($g->validator)->name ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        <a href="{{ route('f41.show', $g) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline mr-3">Voir</a>
                        <a href="{{ route('f41.export.csv', $g) }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">CSV</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-0">
                        <x-empty-state title="Aucune grille"
                                       description="Créez une première version de grille pour commencer."
                                       icon="dashboard-speed-01" />
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($grids->hasPages())
    <div class="border-t border-slate-200 px-5 py-3">
        {{ $grids->links() }}
    </div>
    @endif
</div>
@endsection
