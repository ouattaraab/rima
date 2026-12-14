@extends('layouts.app')

@section('title', $model->code . ' — ' . $model->brand . ' ' . $model->model)
@section('header', $model->brand . ' ' . $model->model . ' (' . $model->code . ')')

@section('content')
@php
    [$libelle, $ton] = ['active' => ['Actif', 'success'], 'draft' => ['Brouillon', 'draft'], 'inactive' => ['Inactif', 'neutral']][$model->status]
        ?? [ucfirst($model->status), 'neutral'];
    $natures = ['Vehicule' => 'Véhicule', 'Moto' => 'Moto'];
    $types = ['create' => 'Création', 'update' => 'Modification', 'activate' => 'Activation', 'deactivate' => 'Désactivation', 'substitution' => 'Substitution'];
    $champs = [
        'status' => 'Statut', 'nature' => 'Nature', 'category_code' => 'Catégorie', 'usage' => 'Usage', 'brand' => 'Marque', 'model' => 'Modèle',
        'version' => 'Version', 'reference_price' => 'Prix de référence', 'price_date' => 'Date du prix', 'warranty_duration_months' => 'Garantie (mois)',
        'warranty_km' => 'Garantie (km)', 'delivery_lead_weeks' => 'Délai de livraison',
    ];
    $sansCode = fn ($texte) => preg_replace('/^(CT|RG)-F\d+-\d+\s*:\s*/', '', $texte);
@endphp

<x-page-header :title="$model->brand . ' ' . $model->model"
               :description="$model->code . ' · ' . ($natures[$model->nature] ?? $model->nature) . ' · ' . $model->category_code"
               :back="route('f41.show', $grid)">
    <x-slot name="actions">
        <x-badge :tone="$ton">{{ $libelle }}</x-badge>
        @if($model->replacedModel)
            <x-badge tone="info">Remplace {{ $model->replacedModel->code }}</x-badge>
        @endif
        @can('grid.manage')
            @if($model->status === 'active')
                <x-btn variant="danger-outline" icon="cancel-circle" data-modal-open="modale-desactivation">Désactiver</x-btn>
            @endif
            @if($model->status !== 'inactive')
                <x-btn variant="secondary" icon="edit-02" :href="route('f41.models.edit', [$grid, $model])">Modifier</x-btn>
            @endif
            @if($model->status === 'draft')
                <form method="POST" action="{{ route('f41.models.activate', [$grid, $model]) }}"
                      data-confirm="Le modèle deviendra disponible dans la grille." data-confirm-title="Activer le modèle ?" data-confirm-label="Activer">
                    @csrf
                    <x-btn type="submit" icon="checkmark-circle-02">Activer</x-btn>
                </form>
            @elseif($model->status === 'active')
                <x-btn icon="refresh" :href="route('f41.models.substitute.form', [$grid, $model])">Substituer</x-btn>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-card title="Caractéristiques">
            <dl class="prima-dl">
                <div><dt>Nature</dt><dd>{{ $natures[$model->nature] ?? $model->nature }}</dd></div>
                <div><dt>Catégorie</dt><dd>{{ $model->category_code }}</dd></div>
                <div><dt>Usage</dt><dd>{{ $model->usage ?? '—' }}</dd></div>
                <div><dt>Marque et modèle</dt><dd>{{ $model->brand }} {{ $model->model }}</dd></div>
                <div><dt>Version</dt><dd>{{ $model->version ?? '—' }}</dd></div>
            </dl>
        </x-card>
        <x-card title="Prix, garantie et délai">
            <dl class="prima-dl">
                <div><dt>Prix de référence</dt><dd class="font-semibold">{{ number_format($model->reference_price, 0, ',', ' ') }} FCFA</dd></div>
                <div><dt>Date du prix</dt><dd>{{ optional($model->price_date)->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Garantie</dt><dd>{{ $model->warranty_duration_months ?? '—' }} mois / {{ $model->warranty_km ?? '—' }} km</dd></div>
                <div><dt>Délai de livraison</dt><dd>{{ $model->delivery_lead_weeks ?? '—' }} semaine(s)</dd></div>
            </dl>
        </x-card>
    </div>

    <h3 class="text-[15px] font-bold text-slate-900 pt-1">Historique des modifications</h3>
    @if($versions->isEmpty())
        <x-empty-state title="Aucun historique" description="Les modifications de ce modèle apparaîtront ici." icon="clock-01" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Motif</th>
                    <th>Auteur</th>
                    <th>Changements</th>
                </tr>
            </thead>
            <tbody>
                @foreach($versions as $v)
                    <tr>
                        <td class="whitespace-nowrap">{{ $v->changed_at->format('d/m/Y H:i') }}</td>
                        <td><x-badge>{{ $types[$v->change_type] ?? ucfirst($v->change_type) }}</x-badge></td>
                        <td>{{ $v->motif ?? '—' }}</td>
                        <td>{{ optional($v->changer)->full_name ?? '—' }}</td>
                        <td>
                            @forelse($v->diff ?? [] as $k => $d)
                                <div>{{ $champs[$k] ?? $k }} : <s class="text-slate-500">{{ is_array($d['before']) ? json_encode($d['before'], JSON_UNESCAPED_UNICODE) : $d['before'] }}</s> → {{ is_array($d['after']) ? json_encode($d['after'], JSON_UNESCAPED_UNICODE) : $d['after'] }}</div>
                            @empty
                                —
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</div>

@can('grid.manage')
    @if($model->status === 'active')
        <x-modal id="modale-desactivation" title="Désactiver le modèle" subtitle="Le modèle ne pourra plus être modifié ensuite.">
            <form id="form-desactivation" method="POST" action="{{ route('f41.models.deactivate', [$grid, $model]) }}">
                @csrf
                <x-textarea name="motif" label="Motif de la désactivation" rows="3" :required="true" maxlength="500" />
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn variant="danger" type="submit" form="form-desactivation">Désactiver</x-btn>
            </x-slot>
        </x-modal>
    @endif
@endcan
@endsection
