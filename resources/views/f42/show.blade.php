@extends('layouts.app')

@section('title', $referential->code . ' — ' . $referential->label)
@section('header', 'Référentiel ' . $referential->code)

@section('content')
@php
    $noms = ['ORG' => 'Organisation', 'VEH' => 'Véhicules', 'STA' => 'Statuts', 'BUD' => 'Budget', 'PAR' => 'Partenaires', 'MOT' => 'Motifs', 'PRM' => 'Paramètres', 'RGL' => 'Règles'];
    $statuts = [
        'draft' => ['Brouillon', 'draft'], 'scheduled' => ['Programmée', 'warning'], 'active' => ['En vigueur', 'success'],
        'expired' => ['Échue', 'neutral'], 'inactive' => ['Inactive', 'danger'],
    ];
    $sansCode = fn ($texte) => preg_replace('/^(CT|RG)-F\d+-\d+\s*:\s*/', '', $texte);
    $modifiables = $referential->values->filter(fn ($v) => in_array($v->status, ['active', 'scheduled']));
@endphp

<x-page-header :title="$referential->label"
               :description="$referential->description ?? 'Référentiel ' . $referential->code"
               :back="route('f42.index', ['family' => $referential->family])">
    @can('referential.manage')
    <x-slot name="actions">
        <x-btn variant="secondary" icon="edit-02" :href="route('f42.edit', $referential)">Modifier</x-btn>
        <x-btn icon="plus-sign" :href="route('f42.values.create', $referential)">Ajouter une valeur</x-btn>
    </x-slot>
    @endcan
</x-page-header>

<div class="space-y-4">
    @if($errors->any())
        <x-alert type="danger" title="Action impossible">{{ $errors->first() }}</x-alert>
    @endif

    {{-- Valeur utilisée par des dossiers : le serveur demande une confirmation explicite. --}}
    @if(session('warning'))
        @php $aDesactiver = $modifiables->firstWhere('id', old('value_id')); @endphp
        <x-alert type="warning" title="Confirmation nécessaire">
            <p>{{ $sansCode(session('warning')) }}</p>
            @can('referential.manage')
                @if($aDesactiver)
                    <form method="POST" action="{{ route('f42.values.deactivate', [$referential, $aDesactiver]) }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="motif" value="{{ old('motif') }}">
                        <input type="hidden" name="confirmed_inactivation" value="1">
                        <x-btn size="sm" variant="danger" type="submit">Désactiver quand même « {{ $aDesactiver->code }} »</x-btn>
                    </form>
                @endif
            @endcan
        </x-alert>
    @endif

    <x-card>
        <dl class="prima-dl">
            <div><dt>Code</dt><dd class="font-mono font-semibold">{{ $referential->code }}</dd></div>
            <div><dt>Famille</dt><dd>{{ $noms[$referential->family] ?? $referential->family }}</dd></div>
            <div><dt>Propriétaire métier</dt><dd>{{ $referential->owner_direction ?: '—' }}</dd></div>
            <div><dt>Type</dt><dd>{{ $referential->is_system ? 'Système' : 'Métier' }}</dd></div>
            <div><dt>Statut</dt><dd><x-badge :tone="$referential->is_active ? 'success' : 'neutral'">{{ $referential->is_active ? 'Actif' : 'Inactif' }}</x-badge></dd></div>
        </dl>
    </x-card>

    <h3 class="text-[15px] font-bold text-slate-900 pt-1">Valeurs ({{ $referential->values->count() }})</h3>

    @if($referential->values->isEmpty())
        <x-empty-state title="Aucune valeur définie" description="Ajoutez une première valeur à ce référentiel." icon="database"
            :actionLabel="auth()->user()->can('referential.manage') ? 'Ajouter une valeur' : null"
            :actionHref="auth()->user()->can('referential.manage') ? route('f42.values.create', $referential) : null" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Libellé</th>
                    <th>Valeur</th>
                    <th>Du</th>
                    <th>Au</th>
                    <th>Statut</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($referential->values as $v)
                    @php [$libelle, $ton] = $statuts[$v->status] ?? [ucfirst($v->status), 'neutral']; @endphp
                    <tr>
                        <td class="font-mono whitespace-nowrap">{{ $v->code }}</td>
                        <td>{{ $v->label }}</td>
                        <td class="max-w-[260px]">
                            @if($v->value_json !== null)
                                <code class="text-[12px] break-all">{{ is_string($v->value_json) ? $v->value_json : json_encode($v->value_json, JSON_UNESCAPED_UNICODE) }}</code>
                            @else
                                —
                            @endif
                        </td>
                        <td class="whitespace-nowrap">{{ $v->effective_from?->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap">{{ $v->effective_to?->format('d/m/Y') ?? '—' }}</td>
                        <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                        <td class="actions">
                            @can('referential.manage')
                                @if(in_array($v->status, ['active', 'scheduled']))
                                    <x-btn size="sm" variant="danger-outline" data-modal-open="desactiver-{{ $v->id }}">Désactiver</x-btn>
                                    <x-btn size="sm" variant="outline" icon="edit-02" :href="route('f42.values.edit', [$referential, $v])">Nouvelle version</x-btn>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif
</div>

@can('referential.manage')
    @foreach($modifiables as $v)
        <x-modal id="desactiver-{{ $v->id }}" title="Désactiver la valeur" :subtitle="$v->code . ' — ' . $v->label">
            <form id="form-desactiver-{{ $v->id }}" method="POST" action="{{ route('f42.values.deactivate', [$referential, $v]) }}">
                @csrf
                <input type="hidden" name="value_id" value="{{ $v->id }}">
                <x-textarea name="motif" id="motif-{{ $v->id }}" value="" label="Motif de la désactivation" rows="3" :required="true" minlength="5" maxlength="500" help="5 caractères au minimum." />
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn variant="danger" type="submit" form="form-desactiver-{{ $v->id }}">Désactiver</x-btn>
            </x-slot>
        </x-modal>
    @endforeach
@endcan
@endsection
