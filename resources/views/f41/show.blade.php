@extends('layouts.app')

@section('title', 'Grille ' . $grid->version)
@section('header', 'Grille ' . $grid->version)

@section('content')
@php
    [$libelleGrille, $tonGrille] = [
        'validated' => ['Validée', 'brand'],
        'submitted' => ['Soumise à validation', 'info'],
        'revision'  => ['En révision', 'warning'],
        'archived'  => ['Archivée', 'neutral'],
    ][$grid->status] ?? [ucfirst($grid->status), 'neutral'];
    $statutsModele = ['active' => ['Actif', 'success'], 'draft' => ['Brouillon', 'draft'], 'inactive' => ['Inactif', 'neutral']];
    $natures = ['Vehicule' => 'Véhicule', 'Moto' => 'Moto'];
    $sansCode = fn ($texte) => preg_replace('/^(CT|RG)-F\d+-\d+\s*:\s*/', '', $texte);
    $filtre = $nature || $categoryCode || $status;
@endphp

<x-page-header :title="'Grille ' . $grid->version"
               :description="($grid->effective_from ? 'Date d\'effet ' . $grid->effective_from->format('d/m/Y') : 'Date d\'effet non définie') . ($grid->notes ? ' · ' . $grid->notes : '')"
               :back="route('f41.index')">
    <x-slot name="actions">
        <x-badge :tone="$tonGrille">{{ $libelleGrille }}</x-badge>
        <x-btn variant="secondary" icon="download-02" :href="route('f41.export.csv', $grid)">Export CSV</x-btn>
        @can('grid.manage')
            @if($grid->status !== 'archived' && $grid->status !== 'revision')
                <form method="POST" action="{{ route('f41.archive', $grid) }}"
                      data-confirm="La grille {{ $grid->version }} ne pourra plus être appliquée." data-confirm-title="Archiver la grille ?" data-confirm-label="Archiver">
                    @csrf
                    <x-btn variant="secondary" type="submit" icon="archive-02">Archiver</x-btn>
                </form>
            @endif
            @if($grid->status === 'revision' && $grid->models()->count() === 0)
                <form method="POST" action="{{ route('f41.destroy', $grid) }}"
                      data-confirm="Cette grille vide sera définitivement supprimée." data-confirm-title="Supprimer la grille ?" data-confirm-label="Supprimer" data-confirm-danger>
                    @csrf @method('DELETE')
                    <x-btn variant="danger-outline" type="submit" icon="delete-02">Supprimer</x-btn>
                </form>
            @endif
            @if($grid->isEditable())
                <x-btn :variant="$grid->isSubmittable() ? 'secondary' : 'primary'" icon="plus-sign" :href="route('f41.models.create', $grid)">Nouveau modèle</x-btn>
                @if($grid->isSubmittable())
                    <form method="POST" action="{{ route('f41.submit', $grid) }}"
                          data-confirm="La grille sera transmise au validateur et ne sera plus modifiable." data-confirm-title="Soumettre à validation ?" data-confirm-label="Soumettre">
                        @csrf
                        <x-btn type="submit" icon="arrow-right-01">Soumettre à validation</x-btn>
                    </form>
                @endif
            @endif
        @endcan
        @can('grid.validate')
            @if($grid->isValidatable())
                <x-btn variant="danger-outline" icon="cancel-circle" data-modal-open="modale-rejet">Rejeter</x-btn>
                <form method="POST" action="{{ route('f41.validate', $grid) }}"
                      data-confirm="Toute autre grille validée sera archivée automatiquement." data-confirm-title="Valider la grille ?" data-confirm-label="Valider">
                    @csrf
                    <x-btn type="submit" icon="checkmark-circle-02">Valider la grille</x-btn>
                </form>
            @endif
        @endcan
    </x-slot>
</x-page-header>

<div class="space-y-4">
    @if($errors->any())
        <x-alert type="danger" title="Action impossible">{{ $errors->first() }}</x-alert>
    @endif

    @if(session('warnings'))
        <x-alert type="warning" title="Avertissements">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach(session('warnings') as $w)
                    <li>{{ $sansCode($w) }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if($grid->rejection_motif && $grid->status === 'revision')
        <x-alert type="danger" :title="'Rejetée le ' . optional($grid->rejected_at)->format('d/m/Y à H:i')">{{ $grid->rejection_motif }}</x-alert>
    @endif

    <div>
        @if($filtre || $models->isNotEmpty())
            <x-filters :action="route('f41.show', $grid)" :keys="['nature', 'category', 'status']">
                <select name="nature" aria-label="Nature">
                    <option value="">Nature : toutes</option>
                    @foreach($natures as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected($nature === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <select name="category" aria-label="Catégorie">
                    <option value="">Catégorie : toutes</option>
                    @foreach($categories as $c)
                        <option value="{{ $c }}" @selected($categoryCode === $c)>{{ $c }}</option>
                    @endforeach
                </select>
                <select name="status" aria-label="Statut">
                    <option value="">Statut : tous</option>
                    @foreach($statutsModele as $valeur => [$libelle])
                        <option value="{{ $valeur }}" @selected($status === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </x-filters>
        @endif

        @if($models->isEmpty())
            <x-empty-state :title="$filtre ? 'Aucun modèle ne correspond' : 'Aucun modèle'"
                           :description="$filtre ? 'Modifiez ou réinitialisez les filtres.' : 'Cette grille ne contient pas encore de modèle.'"
                           icon="truck" />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Marque et modèle</th>
                        <th>Nature</th>
                        <th>Catégorie</th>
                        <th class="num">Prix de référence (FCFA)</th>
                        <th>Statut</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($models as $m)
                        @php [$libelle, $ton] = $statutsModele[$m->status] ?? [ucfirst($m->status), 'neutral']; @endphp
                        <tr>
                            <td class="font-mono font-semibold whitespace-nowrap">{{ $m->code }}</td>
                            <td>{{ $m->brand }} {{ $m->model }} <span class="text-slate-500">{{ $m->version }}</span></td>
                            <td>{{ $natures[$m->nature] ?? $m->nature }}</td>
                            <td>{{ $m->category_code }}</td>
                            <td class="num">{{ number_format($m->reference_price, 0, ',', ' ') }}</td>
                            <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                            <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f41.models.show', [$grid, $m])">Ouvrir</x-btn></td>
                        </tr>
                    @endforeach
                </tbody>
                @if($models->hasPages())
                    <x-slot name="footer">{{ $models->links() }}</x-slot>
                @endif
            </x-table>
        @endif
    </div>
</div>

@can('grid.validate')
    @if($grid->isValidatable())
        <x-modal id="modale-rejet" title="Rejeter la grille" subtitle="La grille repassera en révision.">
            <form id="form-rejet" method="POST" action="{{ route('f41.reject', $grid) }}">
                @csrf
                <x-textarea name="rejection_motif" label="Motif du rejet" rows="3" :required="true" minlength="10" help="10 caractères au minimum." />
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn variant="danger" type="submit" form="form-rejet">Confirmer le rejet</x-btn>
            </x-slot>
        </x-modal>
    @endif
@endcan
@endsection
