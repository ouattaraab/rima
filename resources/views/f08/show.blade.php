@extends('layouts.app')
@section('title', 'Immatriculation ' . $registration->number)
@section('header', 'Immatriculations')
@section('content')

<x-page-header :title="'Immatriculation '.$registration->number" :description="'Châssis : '.($registration->vehicle?->chassis_number ?? '?')" :back="route('f08.index')">
    <x-slot name="actions">
        @can('registration.manage')
            <x-btn variant="secondary" icon="edit-02" :href="route('f08.edit', $registration)">Modifier</x-btn>
        @endcan
        @if($registration->type === 'definitive' && !$registration->verified_by_dbcg)
            @can('registration.verify_dbcg')
                <x-btn icon="checkmark-circle-02" :href="route('f08.verify.form', $registration)">Vérifier (DBCG)</x-btn>
            @endcan
        @endif
    </x-slot>
</x-page-header>

@php
    $wf = $registration->workflow_status;
    [$wfLabel, $wfTone] = [
        'draft' => ['Brouillon', 'draft'],
        'provisional_active' => ['Provisoire active', 'brand'],
        'provisional_expired' => ['Provisoire expirée', 'danger'],
        'pending_dbcg' => ['En attente DBCG', 'warning'],
        'verified' => ['Vérifiée DBCG', 'success'],
        'rejected_by_dbcg' => ['Rejetée par DBCG', 'danger'],
    ][$wf] ?? ['—', 'neutral'];
@endphp

<div class="space-y-4">
    @if(session('warning'))
        <x-alert type="warning">{{ session('warning') }}</x-alert>
    @endif

    @if($registration->workflow_status === 'rejected_by_dbcg')
        <x-alert type="danger" title="Rejet DBCG — à corriger">
            <p>Motif : {{ $registration->rejection_reason }}</p>
            <p>Rejetée le {{ optional($registration->rejected_at)->format('d/m/Y H:i') }}</p>
        </x-alert>
    @elseif($registration->chassis_discrepancy_flag)
        <x-alert type="danger" title="Divergence de châssis">{{ $registration->chassis_discrepancy_notes }}</x-alert>
    @endif

    <x-card title="Caractéristiques">
        <x-slot name="actions">
            @if($registration->type === 'provisional')
                <x-badge tone="warning">Provisoire</x-badge>
            @else
                <x-badge tone="brand">Définitive</x-badge>
            @endif
            <x-badge :tone="$wfTone">{{ $wfLabel }}</x-badge>
        </x-slot>
        <dl class="prima-dl">
            <div><dt>Numéro</dt><dd class="font-mono">{{ $registration->number }}</dd></div>
            <div><dt>Date d’émission</dt><dd>{{ $registration->issue_date?->format('d/m/Y') }}</dd></div>
            @if($registration->type === 'provisional')
                <div><dt>Début de validité</dt><dd>{{ $registration->validity_start?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Fin de validité</dt><dd>{{ $registration->validity_end?->format('d/m/Y') ?? '—' }}</dd></div>
            @endif
            <div><dt>Réf. administrative</dt><dd>{{ $registration->admin_reference ?? '—' }}</dd></div>
            <div><dt>Date de pose</dt><dd>{{ $registration->posted_date?->format('d/m/Y') ?? '—' }}</dd></div>
            @if($registration->document_path)
                <div><dt>Document</dt><dd><x-btn size="sm" variant="outline" icon="download-02" :href="asset('storage/' . $registration->document_path)" target="_blank">Télécharger</x-btn></dd></div>
            @endif
        </dl>
    </x-card>

    <x-card title="Vérification DBCG">
        @if($registration->verified_by_dbcg)
            <x-alert type="success" :title="'Vérifiée par '.($registration->verifier?->full_name ?? 'DBCG')">{{ $registration->verified_at?->format('d/m/Y H:i') }}</x-alert>
        @elseif($registration->type === 'definitive')
            <p class="text-[13px] text-slate-600">En attente de vérification DBCG.</p>
        @else
            <p class="text-[13px] text-slate-500">Non applicable (immatriculation provisoire).</p>
        @endif
    </x-card>

    @if($history->count() > 1)
        <div class="space-y-2">
            <h3 class="text-[15px] font-bold text-slate-900">Historique du véhicule</h3>
            <x-table>
                <thead>
                    <tr><th>Date</th><th>Numéro</th><th>Type</th><th class="actions">Actions</th></tr>
                </thead>
                <tbody>
                    @foreach($history as $h)
                        <tr>
                            <td>{{ $h->created_at->format('d/m/Y') }}</td>
                            <td class="font-mono">{{ $h->number }}</td>
                            <td>
                                @if($h->type === 'provisional')
                                    <x-badge tone="warning" size="sm">Provisoire</x-badge>
                                @else
                                    <x-badge tone="brand" size="sm">Définitive</x-badge>
                                @endif
                            </td>
                            <td class="actions">
                                @if($h->id === $registration->id)
                                    <x-badge tone="neutral" size="sm">Affichée</x-badge>
                                @else
                                    <x-btn size="sm" variant="outline" icon="view" :href="route('f08.show', $h)">Ouvrir</x-btn>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </div>
    @endif
</div>
@endsection
