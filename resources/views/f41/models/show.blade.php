@extends('layouts.app')

@section('title', $model->code . ' — ' . $model->brand . ' ' . $model->model)
@section('header', $model->brand . ' ' . $model->model . ' (' . $model->code . ')')

@section('content')
<div>
    @php
        $statusMeta = match($model->status) {
            'active'   => ['label' => 'Actif',   'tone' => 'brand'],
            'draft'    => ['label' => 'Draft',   'tone' => 'warning'],
            'inactive' => ['label' => 'Inactif', 'tone' => 'neutral'],
            default    => ['label' => $model->status, 'tone' => 'neutral'],
        };
    @endphp

    <x-page-header :title="$model->brand . ' ' . $model->model"
                   :description="$model->code . ' · ' . $model->nature . ' · ' . $model->category_code"
                   :back="route('f41.show', $grid)">
        <x-slot name="actions">
            @can('grid.manage')
                @if($model->status !== 'inactive')
                    <x-btn variant="secondary" icon="edit-02" :href="route('f41.models.edit', [$grid, $model])">Modifier</x-btn>
                @endif
                @if($model->status === 'draft')
                    <form method="POST" action="{{ route('f41.models.activate', [$grid, $model]) }}" class="inline" onsubmit="return confirm('Activer ce modèle ?')">
                        @csrf
                        <x-btn type="submit" icon="checkmark-circle-02">Activer</x-btn>
                    </form>
                @elseif($model->status === 'active')
                    <x-btn variant="secondary" icon="refresh" :href="route('f41.models.substitute.form', [$grid, $model])">Substituer</x-btn>
                    <form method="POST" action="{{ route('f41.models.deactivate', [$grid, $model]) }}" class="inline"
                          onsubmit="return (this.motif.value = prompt('Motif de désactivation ?')) !== null;">
                        @csrf
                        <input type="hidden" name="motif">
                        <x-btn variant="danger-outline" type="submit" icon="cancel-circle">Désactiver</x-btn>
                    </form>
                @endif
            @endcan
        </x-slot>
    </x-page-header>

    <div class="flex flex-wrap items-center gap-2 mb-6">
        <x-badge :tone="$statusMeta['tone']">{{ $statusMeta['label'] }}</x-badge>
        @if($model->replacedModel)
            <x-badge tone="info">Remplace {{ $model->replacedModel->code }}</x-badge>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-8">
        <div class="p-5">
            <h3 class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-3">Caractéristiques</h3>
            <dl class="space-y-2 text-[13px]">
                <div class="flex justify-between"><dt class="text-slate-500">Nature</dt><dd class="font-medium text-slate-900">{{ $model->nature }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Catégorie</dt><dd class="text-slate-700">{{ $model->category_code }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Usage</dt><dd class="text-slate-700">{{ $model->usage ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Marque / modèle</dt><dd class="text-slate-700">{{ $model->brand }} {{ $model->model }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Version</dt><dd class="text-slate-700">{{ $model->version ?? '—' }}</dd></div>
            </dl>
        </div>
        <div class="p-5">
            <h3 class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-3">Prix / Garantie / Délai</h3>
            <dl class="space-y-2 text-[13px]">
                <div class="flex justify-between"><dt class="text-slate-500">Prix référence</dt><dd class="font-mono font-semibold text-slate-900">{{ number_format($model->reference_price, 0, ',', ' ') }} FCFA</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Date du prix</dt><dd class="text-slate-700">{{ optional($model->price_date)->format('d/m/Y') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Garantie</dt><dd class="text-slate-700">{{ $model->warranty_duration_months ?? '—' }} mois / {{ $model->warranty_km ?? '—' }} km</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Délai livraison</dt><dd class="text-slate-700">{{ $model->delivery_lead_weeks ?? '—' }} semaines</dd></div>
            </dl>
        </div>
    </div>

    <div class="p-5">
        <h3 class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-4">Historique des modifications (RG-F41-11)</h3>
        @if($versions->isEmpty())
            <p class="text-[13px] text-slate-400">Aucune version historisée.</p>
        @else
            <table class="min-w-full divide-y divide-slate-100 text-[12px]">
                <thead>
                    <tr>
                        <th class="text-left py-2 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Date</th>
                        <th class="text-left py-2 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Type</th>
                        <th class="text-left py-2 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Motif</th>
                        <th class="text-left py-2 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Auteur</th>
                        <th class="text-left py-2 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Diff</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($versions as $v)
                        <tr>
                            <td class="py-2 whitespace-nowrap text-slate-700">{{ $v->changed_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2"><x-badge tone="neutral">{{ $v->change_type }}</x-badge></td>
                            <td class="py-2 text-slate-600">{{ $v->motif ?? '—' }}</td>
                            <td class="py-2 text-slate-600">{{ optional($v->changer)->name ?? '—' }}</td>
                            <td class="py-2 text-[11px] font-mono text-slate-500">
                                @if($v->diff)
                                    @foreach($v->diff as $k => $d)
                                        <div>{{ $k }} : <s>{{ is_array($d['before']) ? json_encode($d['before']) : $d['before'] }}</s> → {{ is_array($d['after']) ? json_encode($d['after']) : $d['after'] }}</div>
                                    @endforeach
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
