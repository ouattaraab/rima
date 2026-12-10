@extends('layouts.app')

@section('title', 'Historique par modèle')
@section('header', 'Historique par modèle')

@section('content')
@php
    $types = ['create' => 'Création', 'update' => 'Modification', 'activate' => 'Activation', 'deactivate' => 'Désactivation', 'substitution' => 'Substitution'];
    $champs = [
        'status' => 'Statut', 'nature' => 'Nature', 'category_code' => 'Catégorie', 'usage' => 'Usage', 'brand' => 'Marque', 'model' => 'Modèle',
        'version' => 'Version', 'reference_price' => 'Prix de référence', 'price_date' => 'Date du prix', 'warranty_duration_months' => 'Garantie (mois)',
        'warranty_km' => 'Garantie (km)', 'delivery_lead_weeks' => 'Délai de livraison',
    ];
@endphp

<x-page-header title="Historique par modèle"
               :description="$model ? 'Modèle ' . $model->code . ' · ' . $versions->count() . ' version(s)' : 'Comparez les valeurs avant et après chaque modification.'" />

@include('f41.partials.nav')

<x-filters :keys="['model_code']">
    <select name="model_code" aria-label="Modèle" class="!max-w-[420px]">
        <option value="">Choisir un modèle…</option>
        @foreach($allModels as $m)
            <option value="{{ $m->code }}" @selected($modelCode === $m->code)>{{ $m->code }} ({{ $m->brand }} {{ $m->model }})</option>
        @endforeach
    </select>
</x-filters>

@if(!$model)
    <x-empty-state title="Aucun modèle sélectionné" description="Choisissez un modèle pour afficher son historique." icon="search-01" />
@elseif($versions->isEmpty())
    <x-empty-state title="Aucun événement historisé" icon="clock-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Motif</th>
                <th>Changements (avant → après)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($versions as $v)
                <tr>
                    <td class="whitespace-nowrap">{{ $v->changed_at->format('d/m/Y H:i') }}</td>
                    <td><x-badge>{{ $types[$v->change_type] ?? ucfirst($v->change_type) }}</x-badge></td>
                    <td>{{ $v->motif ?: '—' }}</td>
                    <td>
                        @forelse($v->diff ?? [] as $field => $change)
                            <div>
                                <strong>{{ $champs[$field] ?? $field }}</strong> :
                                <span class="line-through text-rose-700">{{ is_array($change['before']) ? json_encode($change['before'], JSON_UNESCAPED_UNICODE) : ($change['before'] ?? 'vide') }}</span>
                                →
                                <span class="text-emerald-700">{{ is_array($change['after']) ? json_encode($change['after'], JSON_UNESCAPED_UNICODE) : ($change['after'] ?? 'vide') }}</span>
                            </div>
                        @empty
                            —
                        @endforelse
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
