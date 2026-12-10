@extends('layouts.app')

@section('title', $referential->code . ' — ' . $referential->label)
@section('header', 'Référentiel ' . $referential->code)

@section('content')
<div>
    <x-page-header :title="$referential->label"
                   :description="$referential->description ?? 'Référentiel ' . $referential->code"
                   :back="route('f42.index', ['family' => $referential->family])">
        <x-slot name="actions">
            @can('referential.manage')
                <x-btn variant="secondary" icon="edit-02" :href="route('f42.edit', $referential)">Modifier</x-btn>
            @endcan
        </x-slot>
    </x-page-header>

    {{-- Cartouche informations --}}
    <div class="p-5 mb-6">
        <div class="flex flex-wrap items-center gap-3 mb-3">
            <span class="font-mono text-[18px] font-bold text-slate-900">{{ $referential->code }}</span>
            <x-badge tone="neutral">{{ $referential->family }}</x-badge>
            @if($referential->is_active)
                <x-badge tone="brand">Actif</x-badge>
            @else
                <x-badge tone="draft">Inactif</x-badge>
            @endif
            @if($referential->is_system)
                <x-badge tone="indigo">Système</x-badge>
            @else
                <x-badge tone="neutral">Métier</x-badge>
            @endif
        </div>
        @if($referential->owner_direction)
            <p class="text-[12px] text-slate-500">
                Propriétaire métier : <span class="font-medium text-slate-700">{{ $referential->owner_direction }}</span>
            </p>
        @endif
    </div>

    {{-- Section Valeurs --}}
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-[15px] font-semibold text-slate-900">Valeurs ({{ $referential->values->count() }})</h3>
            <p class="text-[12px] text-slate-500">Toutes les valeurs du référentiel, incluant les versions scheduled et archivées.</p>
        </div>
        @can('referential.manage')
            <x-btn icon="plus-sign" size="sm" :href="route('f42.values.create', $referential)">Ajouter une valeur</x-btn>
        @endcan
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Code valeur</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Libellé</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Valeur</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Effet du</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Au</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($referential->values as $v)
                <tr class="hover:bg-slate-50/50 transition-colors {{ $v->status === 'active' ? '' : 'opacity-60' }}">
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] font-mono text-slate-900">{{ $v->code }}</td>
                    <td class="px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $v->label }}</td>
                    <td class="px-5 py-3 border-l border-slate-100">
                        @if($v->value_json)
                            <code class="text-[11px] bg-slate-100 px-1.5 py-0.5 font-mono">{{ json_encode($v->value_json, JSON_UNESCAPED_UNICODE) }}</code>
                        @else
                            <span class="text-[12px] text-slate-300">—</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] text-slate-500 border-l border-slate-100">{{ $v->effective_from?->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] text-slate-500 border-l border-slate-100">{{ $v->effective_to?->format('d/m/Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @php
                            $toneMap = [
                                'draft' => 'draft',
                                'scheduled' => 'warning',
                                'active' => 'brand',
                                'expired' => 'neutral',
                                'inactive' => 'danger',
                            ];
                        @endphp
                        <x-badge :tone="$toneMap[$v->status] ?? 'neutral'">{{ $v->status }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        @can('referential.manage')
                            @if(in_array($v->status, ['active', 'scheduled']))
                                <a href="{{ route('f42.values.edit', [$referential, $v]) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline mr-3">Nouvelle version</a>
                                <form method="POST" action="{{ route('f42.values.deactivate', [$referential, $v]) }}" class="inline"
                                      onsubmit="const m = prompt('Motif de désactivation (min. 5 car.)'); if(!m || m.length < 5){return false;} this.querySelector('input[name=motif]').value = m;">
                                    @csrf
                                    <input type="hidden" name="motif">
                                    <button type="submit" class="text-[12px] text-rose-600 hover:underline">Désactiver</button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="p-0">
                        <x-empty-state title="Aucune valeur définie"
                                       description="Ajoutez une première valeur pour commencer à versionner ce référentiel."
                                       icon="database"
                                       actionLabel="Ajouter une valeur"
                                       :actionHref="route('f42.values.create', $referential)" />
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
