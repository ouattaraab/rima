@extends('layouts.app')
@section('title', 'Immatriculation ' . $registration->number)
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculation {{ $registration->number }}" description="Châssis : {{ $registration->vehicle?->chassis_number ?? '?' }}" back="{{ route('f08.index') }}">
    <x-slot name="actions">
        @can('registration.manage')
            <x-btn variant="secondary" icon="edit-02" href="{{ route('f08.edit', $registration) }}">Modifier</x-btn>
        @endcan
        @if($registration->type === 'definitive' && !$registration->verified_by_dbcg)
            @can('registration.verify_dbcg')
                <x-btn icon="checkmark-circle-02" href="{{ route('f08.verify.form', $registration) }}">Vérifier (DBCG)</x-btn>
            @endcan
        @endif
    </x-slot>
</x-page-header>

@php
    $wf = $registration->workflow_status;
    $wfLabel = [
        'draft' => 'Brouillon',
        'provisional_active' => 'Provisoire active',
        'provisional_expired' => 'Provisoire expirée',
        'pending_dbcg' => 'En attente DBCG',
        'verified' => 'Vérifiée DBCG',
        'rejected_by_dbcg' => 'Rejetée par DBCG',
    ][$wf] ?? $wf;
    $wfTone = [
        'verified' => 'success',
        'rejected_by_dbcg' => 'danger',
        'pending_dbcg' => 'warning',
        'provisional_active' => 'brand',
        'provisional_expired' => 'danger',
    ][$wf] ?? 'default';
@endphp

<div class="mb-5 flex items-center gap-2">
    @if($registration->type === 'provisional')
        <x-badge tone="warning">Provisoire</x-badge>
    @else
        <x-badge tone="brand">Définitive</x-badge>
    @endif
    <x-badge tone="{{ $wfTone }}">{{ $wfLabel }}</x-badge>
</div>

@if($registration->workflow_status === 'rejected_by_dbcg')
<div class="mb-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <p class="text-[13px] font-semibold text-rose-700">⚠ Rejet DBCG — à corriger (CT-F08-04)</p>
    <p class="text-[12px] text-rose-600 mt-1">Motif : {{ $registration->rejection_reason }}</p>
    <p class="text-[11px] text-rose-500 mt-1">Rejetée le {{ optional($registration->rejected_at)->format('d/m/Y H:i') }}</p>
</div>
@elseif($registration->chassis_discrepancy_flag)
<div class="mb-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <p class="text-[13px] font-semibold text-rose-700">⚠ Divergence de châssis</p>
    <p class="text-[12px] text-rose-600 mt-1">{{ $registration->chassis_discrepancy_notes }}</p>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="p-5">
        <p class="text-[13px] font-semibold text-slate-900 mb-4">Caractéristiques</p>
        <dl class="text-[13px] space-y-2.5">
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Numéro</dt><dd class="font-mono text-slate-900">{{ $registration->number }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Type</dt><dd class="text-slate-900 capitalize">{{ $registration->type }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Date émission</dt><dd class="text-slate-900">{{ $registration->issue_date?->format('d/m/Y') }}</dd></div>
            @if($registration->type === 'provisional')
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Validité début</dt><dd class="text-slate-900">{{ $registration->validity_start?->format('d/m/Y') ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Validité fin</dt><dd class="text-slate-900">{{ $registration->validity_end?->format('d/m/Y') ?? '—' }}</dd></div>
            @endif
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Réf. admin</dt><dd class="text-slate-900">{{ $registration->admin_reference ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Date de pose</dt><dd class="text-slate-900">{{ $registration->posted_date?->format('d/m/Y') ?? '—' }}</dd></div>
            @if($registration->document_path)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Document</dt><dd><a href="{{ asset('storage/' . $registration->document_path) }}" target="_blank" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline inline-flex items-center gap-1"><x-icon name="download-02" size="sm" />Télécharger</a></dd></div>
            @endif
        </dl>
    </div>

    <div class="p-5">
        <p class="text-[13px] font-semibold text-slate-900 mb-4">Vérification DBCG</p>
        @if($registration->verified_by_dbcg)
            <div class="border-l-4 border-emerald-500 bg-emerald-50 px-4 py-3 text-[13px]">
                <p class="text-emerald-700"><strong>Vérifiée</strong> par {{ $registration->verifier?->name ?? 'DBCG' }}</p>
                <p class="text-[12px] text-emerald-600 mt-1">{{ $registration->verified_at?->format('d/m/Y H:i') }}</p>
            </div>
        @elseif($registration->type === 'definitive')
            <div class="border-l-4 border-sky-500 bg-sky-50 px-4 py-3 text-[13px] text-sky-700">
                En attente de vérification DBCG.
            </div>
        @else
            <p class="text-[13px] text-slate-500">Non applicable (provisoire)</p>
        @endif
    </div>
</div>

@if($history->count() > 1)
<div class="mt-8">
    <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3">Historique du véhicule</p>
    <div class="border border-slate-200">
        <ul class="divide-y divide-slate-100 text-[13px]">
            @foreach($history as $h)
                <li class="flex items-center gap-3 px-4 py-2.5">
                    <span class="text-[12px] text-slate-500 w-20 shrink-0">{{ $h->created_at->format('d/m/Y') }}</span>
                    <span class="font-mono text-slate-900 flex-1">{{ $h->number }}</span>
                    @if($h->type === 'provisional')
                        <x-badge tone="warning" size="sm">Provisoire</x-badge>
                    @else
                        <x-badge tone="brand" size="sm">Définitive</x-badge>
                    @endif
                    @if($h->id === $registration->id)
                        <span class="text-[11px] text-[#2DB56B] font-semibold">(courante)</span>
                    @else
                        <a href="{{ route('f08.show', $h) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">voir</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif
@endsection
