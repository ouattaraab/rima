@extends('layouts.app')

@section('title', 'Grille ' . $grid->version)
@section('header', 'Grille ' . $grid->version)

@section('content')
<div>
    @php
        $statusLabel = match($grid->status) {
            'validated' => ['label' => 'Validée', 'tone' => 'brand'],
            'submitted' => ['label' => 'Soumise à validation', 'tone' => 'info'],
            'revision'  => ['label' => 'En révision', 'tone' => 'warning'],
            default     => ['label' => 'Archivée', 'tone' => 'neutral'],
        };
    @endphp

    <x-page-header :title="'Grille ' . $grid->version"
                   :description="($grid->effective_from ? 'Date d\'effet ' . $grid->effective_from->format('d/m/Y') . ' · ' : '') . ($grid->notes ?? '—')"
                   :back="route('f41.index')">
        <x-slot name="actions">
            <x-btn variant="secondary" icon="download-02" :href="route('f41.export.csv', $grid)">Export CSV</x-btn>
            @can('grid.manage')
                @if($grid->isEditable())
                    <x-btn icon="plus-sign" :href="route('f41.models.create', $grid)">Nouveau modèle</x-btn>
                    @if($grid->isSubmittable())
                        <form method="POST" action="{{ route('f41.submit', $grid) }}" class="inline" onsubmit="return confirm('Soumettre cette grille à validation ?')">
                            @csrf
                            <x-btn variant="primary" type="submit" icon="arrow-right-01">Soumettre à validation</x-btn>
                        </form>
                    @endif
                @endif
                @if($grid->status === 'revision' && $grid->models()->count() === 0)
                    <form method="POST" action="{{ route('f41.destroy', $grid) }}" class="inline" onsubmit="return confirm('Supprimer définitivement cette grille vide ?')">
                        @csrf @method('DELETE')
                        <x-btn variant="danger" type="submit" icon="delete-02">Supprimer</x-btn>
                    </form>
                @endif
            @endcan
            @can('grid.validate')
                @if($grid->isValidatable())
                    <form method="POST" action="{{ route('f41.validate', $grid) }}" class="inline" onsubmit="return confirm('Valider cette grille ? Toute autre grille validée sera archivée automatiquement (RG-F41-03).')">
                        @csrf
                        <x-btn variant="primary" type="submit" icon="checkmark-circle-02">Valider la grille</x-btn>
                    </form>
                    <button type="button" onclick="document.getElementById('reject-form').classList.toggle('hidden')"
                            class="rounded-full border border-rose-300 bg-white text-rose-600 text-[13px] font-medium px-3 py-2 hover:bg-rose-50">
                        Rejeter
                    </button>
                @endif
            @endcan
            @can('grid.manage')
                @if($grid->status !== 'archived' && $grid->status !== 'revision')
                    <form method="POST" action="{{ route('f41.archive', $grid) }}" class="inline" onsubmit="return confirm('Archiver cette grille ?')">
                        @csrf
                        <x-btn variant="secondary" type="submit" icon="archive-02">Archiver</x-btn>
                    </form>
                @endif
            @endcan
        </x-slot>
    </x-page-header>

    @can('grid.validate')
        @if($grid->isValidatable())
            <form id="reject-form" method="POST" action="{{ route('f41.reject', $grid) }}" class="hidden mb-4 rounded-lg border border-rose-200 bg-rose-50/50 p-4">
                @csrf
                <label class="text-[12px] font-medium text-rose-700 mb-1 block">Motif de rejet (≥ 10 caractères)</label>
                <textarea name="rejection_motif" rows="2" required minlength="10"
                          class="w-full rounded-lg border-rose-200 text-[13px]"></textarea>
                <div class="mt-2 flex gap-2">
                    <button type="submit" class="rounded-full bg-rose-600 text-white text-[13px] font-medium px-3 py-1.5">Confirmer le rejet</button>
                    <button type="button" onclick="document.getElementById('reject-form').classList.add('hidden')" class="rounded-full bg-white border border-slate-200 text-slate-600 text-[13px] font-medium px-3 py-1.5">Annuler</button>
                </div>
            </form>
        @endif
    @endcan

    @if(session('warnings'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[12px] text-amber-800">
            <strong class="font-semibold">Avertissements :</strong>
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach(session('warnings') as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($grid->rejection_motif && $grid->status === 'revision')
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-[12px] text-rose-800">
            <strong class="font-semibold">Dernier rejet validateur :</strong> {{ $grid->rejection_motif }}
            <span class="text-rose-500 ml-2">(le {{ optional($grid->rejected_at)->format('d/m/Y H:i') }})</span>
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3 mb-5">
        <span class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Statut :</span>
        <x-badge :tone="$statusLabel['tone']">{{ $statusLabel['label'] }}</x-badge>
    </div>

    {{-- Filtres --}}
    <form method="GET" class="border-b border-slate-200 pb-4 mb-5">
        <div class="flex flex-wrap items-center gap-3">
            <select name="nature" class="filter-input flex-1 min-w-0">
                <option value="">Nature : Toutes</option>
                <option value="Vehicule" @selected($nature==='Vehicule')>Véhicule</option>
                <option value="Moto" @selected($nature==='Moto')>Moto</option>
            </select>
            <select name="category" class="filter-input flex-1 min-w-0">
                <option value="">Catégorie : Toutes</option>
                @foreach($categories as $c)
                    <option value="{{ $c }}" @selected($categoryCode===$c)>{{ $c }}</option>
                @endforeach
            </select>
            <select name="status" class="filter-input flex-1 min-w-0">
                <option value="">Statut : Tous</option>
                <option value="draft" @selected($status==='draft')>Draft</option>
                <option value="active" @selected($status==='active')>Actif</option>
                <option value="inactive" @selected($status==='inactive')>Inactif</option>
            </select>
            <x-btn type="submit">Filtrer</x-btn>
            @if($nature || $categoryCode || $status)
                <a href="{{ route('f41.show', $grid) }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Réinitialiser</a>
            @endif
        </div>
    </form>

    {{-- Table des modèles --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Code</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Nature</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Catégorie</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Marque / Modèle</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Prix réf. (FCFA)</th>
                    <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                    <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($models as $m)
                <tr class="hover:bg-slate-50/50 transition-colors {{ $m->status === 'inactive' ? 'opacity-60' : '' }}">
                    <td class="whitespace-nowrap px-5 py-3 font-mono text-[13px] font-semibold text-slate-900">{{ $m->code }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $m->nature }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-500 border-l border-slate-100">{{ $m->category_code }}</td>
                    <td class="px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">
                        {{ $m->brand }} {{ $m->model }} <span class="text-slate-400">{{ $m->version }}</span>
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] font-mono text-slate-900 border-l border-slate-100">{{ number_format($m->reference_price, 0, ',', ' ') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($m->status === 'active')
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-emerald-600">
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Actif
                            </span>
                        @elseif($m->status === 'draft')
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-amber-600">
                                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> Draft
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-slate-400">
                                <span class="w-1.5 h-1.5 bg-slate-300 rounded-full"></span> Inactif
                            </span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        <a href="{{ route('f41.models.show', [$grid, $m]) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Voir</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="p-0">
                        <x-empty-state title="Aucun modèle"
                                       description="Ajoutez un premier modèle à cette grille."
                                       icon="truck" />
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($models->hasPages())
    <div class="border-t border-slate-200 px-5 py-3">
        {{ $models->links() }}
    </div>
    @endif
</div>
@endsection
