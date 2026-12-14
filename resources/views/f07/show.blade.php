@extends('layouts.app')
@section('title', 'Fiche de réception')
@section('header', 'Réception conformité')
@section('content')

@php
    $variances = $delivery->conformity_variances ?? [];
    $hasVariance = ($variances['has_blocker'] ?? false) || ($variances['has_major'] ?? false) || ($variances['has_minor'] ?? false);
    $openReserves = $delivery->reserves->where('status', 'open')->count();
    $ctf07_04_ok = !$hasVariance || $openReserves > 0;
    $missingDocs = $missingDocs ?? [];
    $missingPhotos = $missingPhotos ?? [];
    $readyForValidation = empty($missingDocs) && empty($missingPhotos) && $ctf07_04_ok && $delivery->damages->every(fn($d) => !empty($d->photo_paths));

    $severites = ['blocker' => ['Bloquante', 'danger'], 'major' => ['Majeure', 'warning'], 'minor' => ['Mineure', 'info']];
    $emplacements = ['front'=>'Avant','rear'=>'Arrière','left_side'=>'Gauche','right_side'=>'Droit','roof'=>'Toit','interior'=>'Intérieur','engine'=>'Moteur','wheels'=>'Roues','other'=>'Autre'];
    $dommages = ['scratch'=>'Rayure','dent'=>'Choc','crack'=>'Fissure','broken'=>'Cassé','missing_part'=>'Pièce manquante','other'=>'Autre'];
@endphp

<x-page-header title="Fiche de réception" :description="'BL '.$delivery->delivery_bl_number.' — '.optional($delivery->delivery_date)->format('d/m/Y')" :back="route('f07.index')">
    <x-slot name="actions">
        @if($delivery->status === 'draft')
            <x-btn variant="secondary" icon="edit-02" :href="route('f07.edit', $delivery)">Modifier</x-btn>
            @if($readyForValidation)
                <x-btn icon="checkmark-circle-02" :href="route('f07.validateForm', $delivery)">Valider</x-btn>
            @else
                <x-btn disabled title="Complétez les éléments manquants ci-dessous">Valider (prérequis manquants)</x-btn>
            @endif
        @endif
    </x-slot>
</x-page-header>

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</x-alert>
@endif

<div class="space-y-4">

{{-- Avancement --}}
@php
    $steps = [
        ['t'=>'Avis de disponibilité','ok'=>$delivery->availability_notified_date!==null],
        ['t'=>'Fiche saisie','ok'=>!empty($delivery->chassis_number)],
        ['t'=>'Documents','ok'=>empty($missingDocs)],
        ['t'=>'Photos','ok'=>empty($missingPhotos)],
        ['t'=>'Validation','ok'=>$delivery->status==='validated'],
    ];
@endphp
<div class="flex flex-wrap items-center gap-2">
    @foreach($steps as $i => $s)
        <x-badge :tone="$s['ok'] ? 'success' : 'neutral'">
            @if($s['ok'])<x-icon name="tick-02" size="xs" />@endif
            {{ $i+1 }}. {{ $s['t'] }}
        </x-badge>
    @endforeach
</div>

<x-card title="Suivi de la fiche">
    <dl class="prima-dl">
        <div><dt>Statut</dt><dd>
            @if($delivery->status === 'validated')<x-badge tone="brand">Validée</x-badge>
            @elseif($delivery->status === 'reserved')<x-badge tone="warning">Réserves ouvertes</x-badge>
            @else<x-badge tone="draft">Brouillon</x-badge>@endif
        </dd></div>
        <div><dt>Avis de disponibilité</dt><dd>{{ optional($delivery->availability_notified_date)->format('d/m/Y') ?? '—' }}</dd></div>
        <div><dt>Lieu de livraison</dt><dd>{{ $delivery->delivery_place ?? '—' }}</dd></div>
        <div><dt>Réceptionné par</dt><dd>{{ optional($delivery->receiver)->full_name ?? '—' }}</dd></div>
        <div><dt>Validé par</dt><dd>{{ optional($delivery->validator)->full_name ?? '—' }}</dd></div>
        <div><dt>Véhicule créé</dt><dd>
            @if($delivery->vehicle)
                <span class="font-mono">{{ $delivery->vehicle->chassis_number }}</span>
                <x-badge tone="brand">{{ $delivery->vehicle->current_status ?: $delivery->vehicle->status }}</x-badge>
            @else
                —
            @endif
        </dd></div>
    </dl>
</x-card>

<x-card title="Identification et caractéristiques réelles">
    <dl class="prima-dl">
        <div><dt>Châssis (VIN)</dt><dd class="font-mono">{{ $delivery->chassis_number ?: '—' }}</dd></div>
        <div><dt>Moteur</dt><dd class="font-mono">{{ $delivery->engine_number ?: '—' }}</dd></div>
        <div><dt>Version</dt><dd>{{ $delivery->vehicle_version ?: '—' }}</dd></div>
        <div><dt>Année</dt><dd>{{ $delivery->manufacturing_year ?: '—' }}</dd></div>
        <div><dt>Couleur</dt><dd>{{ $delivery->color_received ?: '—' }}</dd></div>
        <div><dt>Énergie</dt><dd>{{ $delivery->energy_type ?: '—' }}</dd></div>
        <div><dt>Puissance fiscale</dt><dd>{{ $delivery->fiscal_power ? $delivery->fiscal_power.' CV' : '—' }}</dd></div>
        <div><dt>Boîte de vitesses</dt><dd>{{ $delivery->transmission_type ?: '—' }}</dd></div>
        <div><dt>Places</dt><dd>{{ $delivery->seats_count ?: '—' }}</dd></div>
        <div><dt>PTAC / Charge utile</dt><dd>{{ $delivery->ptac_kg ?: '—' }} / {{ $delivery->payload_kg ?: '—' }} kg</dd></div>
        <div><dt>Km à la livraison</dt><dd>{{ $delivery->delivery_mileage ?: 0 }}</dd></div>
        <div><dt>Garantie</dt><dd>{{ $delivery->warranty_months ?: '—' }} mois / {{ $delivery->warranty_km ?: '—' }} km</dd></div>
    </dl>
</x-card>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
    <x-card title="Documents">
        @if(empty($missingDocs))
            <x-badge tone="success">Complets</x-badge>
        @else
            <ul class="space-y-1.5">
                @foreach($missingDocs as $label)<li class="flex items-center gap-2 text-[13px]"><x-badge tone="danger" size="sm">Manquant</x-badge>{{ $label }}</li>@endforeach
            </ul>
        @endif
    </x-card>
    <x-card title="Photos">
        @if(empty($missingPhotos))
            <x-badge tone="success">Les 6 vues sont renseignées</x-badge>
        @else
            <ul class="space-y-1.5">
                @foreach($missingPhotos as $label)<li class="flex items-center gap-2 text-[13px]"><x-badge tone="danger" size="sm">Manquante</x-badge>{{ $label }}</li>@endforeach
            </ul>
        @endif
    </x-card>
    <x-card title="Conformité à la commande">
        <div class="flex flex-wrap gap-2">
            @if($variances['has_blocker'] ?? false)<x-badge tone="danger">Écart bloquant</x-badge>@endif
            @if($variances['has_major'] ?? false)<x-badge tone="warning">Écart majeur</x-badge>@endif
            @if($variances['has_minor'] ?? false)<x-badge tone="info">Écart mineur</x-badge>@endif
            @if(!$hasVariance)<x-badge tone="success">Conforme</x-badge>@endif
        </div>
        @if($hasVariance)
            <p class="text-[12px] text-amber-700 mt-2">Au moins un écart détecté : ouvrez une réserve avant de valider.</p>
        @endif
    </x-card>
</div>

<x-card :title="'Réserves ('.$delivery->reserves->count().')'">
    <x-slot name="actions">
        @if($delivery->status === 'draft')
            <x-btn size="sm" variant="outline" icon="plus-sign" :href="route('f07.reserves.create', $delivery)">Nouvelle réserve</x-btn>
        @endif
    </x-slot>
    @forelse($delivery->reserves as $r)
        @php [$libelle, $ton] = $severites[$r->severity] ?? [ucfirst($r->severity), 'neutral']; @endphp
        <div class="flex items-start justify-between gap-3 py-2 border-b-2 border-white last:border-b-0">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :tone="$ton">{{ $libelle }}</x-badge>
                    @if($r->status === 'lifted')
                        <x-badge tone="success">Levée {{ optional($r->lifted_at)->format('d/m/Y') }}</x-badge>
                    @else
                        <x-badge tone="warning">Ouverte</x-badge>
                    @endif
                </div>
                <p class="text-[13px] text-slate-700 mt-1">{{ $r->description }}</p>
            </div>
            @if($r->status === 'open')
                @can('delivery.manage')
                    <x-btn size="sm" variant="outline" icon="checkmark-circle-02" :href="route('f07.reserves.edit', [$delivery, $r])">Lever</x-btn>
                @endcan
            @endif
        </div>
    @empty
        <p class="text-[12px] text-slate-500">Aucune réserve.</p>
    @endforelse
</x-card>

<x-card :title="'Dommages physiques ('.$delivery->damages->count().')'">
    <x-slot name="actions">
        @if($delivery->status === 'draft')
            <x-btn size="sm" variant="outline" icon="plus-sign" data-modal-open="ajout-dommage">Ajouter un dommage</x-btn>
        @endif
    </x-slot>
    @forelse($delivery->damages as $d)
        <div class="py-2 border-b-2 border-white last:border-b-0">
            <div class="flex flex-wrap items-center gap-2 text-[12px] text-slate-500">
                <x-badge tone="danger">{{ $dommages[$d->severity] ?? ucfirst($d->severity) }}</x-badge>
                <span>{{ $emplacements[$d->location] ?? $d->location }}</span>
                <span>— {{ count((array)$d->photo_paths) }} photo(s)</span>
            </div>
            <p class="text-[13px] text-slate-700 mt-1">{{ $d->description }}</p>
        </div>
    @empty
        <p class="text-[12px] text-slate-500">Aucun dommage.</p>
    @endforelse
</x-card>
</div>

@if($delivery->status === 'draft')
<x-modal id="ajout-dommage" title="Ajouter un dommage">
    <form id="form-dommage" method="POST" action="{{ route('f07.damages.store', $delivery) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @csrf
        <x-select name="location" label="Emplacement" required :options="$emplacements" />
        <x-select name="severity" label="Type de dommage" required :options="$dommages" />
        <x-input name="description" label="Description" required minlength="5" class="sm:col-span-2" />
        <x-input name="photo_paths[]" id="photo_path" label="Photo (chemin du fichier)" required placeholder="photo.jpg" class="sm:col-span-2" />
    </form>
    <x-slot name="footer">
        <x-btn variant="outline" data-modal-close>Annuler</x-btn>
        <x-btn type="submit" form="form-dommage">Enregistrer le dommage</x-btn>
    </x-slot>
</x-modal>
@endif
@endsection
