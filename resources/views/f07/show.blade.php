@extends('layouts.app')
@section('title', 'Fiche de réception')
@section('header', 'Réception conformité')
@section('content')

@php
    $photos = (array) ($delivery->photos ?? []);
    $dot = (array) ($delivery->dotation ?? []);
    $variances = $delivery->conformity_variances ?? [];
    $hasVariance = ($variances['has_blocker'] ?? false) || ($variances['has_major'] ?? false) || ($variances['has_minor'] ?? false);
    $openReserves = $delivery->reserves->where('status', 'open')->count();
    $ctf07_04_ok = !$hasVariance || $openReserves > 0;
    $missingDocs = $missingDocs ?? [];
    $missingPhotos = $missingPhotos ?? [];
    $readyForValidation = empty($missingDocs) && empty($missingPhotos) && $ctf07_04_ok && $delivery->damages->every(fn($d) => !empty($d->photo_paths));
@endphp

<x-page-header title="Fiche de réception" description="BL {{ $delivery->delivery_bl_number }} — {{ optional($delivery->delivery_date)->format('d/m/Y') }}" back="{{ route('f07.index') }}">
    <x-slot name="actions">
        @if($delivery->status === 'draft')
            <x-btn variant="secondary" icon="edit-02" href="{{ route('f07.edit', $delivery) }}">Modifier</x-btn>
            @if($readyForValidation)
                <x-btn icon="checkmark-circle-02" href="{{ route('f07.validateForm', $delivery) }}">Valider</x-btn>
            @else
                <x-btn variant="secondary" disabled>Valider (prérequis manquants)</x-btn>
            @endif
        @endif
    </x-slot>
</x-page-header>

{{-- BANDEAU WORKFLOW CDC --}}
<div class="grid grid-cols-1 sm:grid-cols-5 gap-3 mb-6">
    @php
        $steps = [
            ['t'=>'Avis dispo','ok'=>$delivery->availability_notified_date!==null],
            ['t'=>'Fiche saisie','ok'=>!empty($delivery->chassis_number)],
            ['t'=>'Docs OK','ok'=>empty($missingDocs)],
            ['t'=>'Photos F09','ok'=>empty($missingPhotos)],
            ['t'=>'Validée','ok'=>$delivery->status==='validated'],
        ];
    @endphp
    @foreach($steps as $i => $s)
        <div class="p-3 rounded-lg {{ $s['ok']?'bg-emerald-50 border-emerald-200':'bg-slate-50 border-slate-200' }} border">
            <div class="text-[11px] text-slate-400 uppercase">Étape {{ $i+1 }}</div>
            <div class="text-[13px] font-semibold text-slate-900">{{ $s['t'] }}</div>
            <div class="text-[18px]">{{ $s['ok']?'✅':'⚪' }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    {{-- Identification & caractéristiques --}}
    <div class="lg:col-span-2 p-5 bg-white rounded-lg border border-slate-200">
        <p class="text-[13px] font-semibold text-slate-900 mb-4">Identification & caractéristiques réelles</p>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-[13px]">
            <div><dt class="text-[11px] text-slate-400 uppercase">Châssis (VIN)</dt><dd class="font-mono text-slate-900 mt-0.5">{{ $delivery->chassis_number ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Moteur</dt><dd class="font-mono text-slate-900 mt-0.5">{{ $delivery->engine_number ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Version</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->vehicle_version ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Année</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->manufacturing_year ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Couleur</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->color_received ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Énergie</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->energy_type ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Puissance fiscale</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->fiscal_power ? $delivery->fiscal_power.' CV' : '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Boîte</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->transmission_type ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Places</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->seats_count ?: '—' }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">PTAC / Charge utile</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->ptac_kg ?: '—' }} / {{ $delivery->payload_kg ?: '—' }} kg</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Km livraison</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->delivery_mileage ?: 0 }}</dd></div>
            <div><dt class="text-[11px] text-slate-400 uppercase">Garantie</dt><dd class="text-slate-900 mt-0.5">{{ $delivery->warranty_months ?: '—' }} mois / {{ $delivery->warranty_km ?: '—' }} km</dd></div>
        </dl>
    </div>

    {{-- Statut --}}
    <div class="p-5 bg-white rounded-lg border border-slate-200 space-y-4 text-[13px]">
        <div>
            <p class="text-[11px] text-slate-400 uppercase">Statut fiche</p>
            <div class="mt-1">
                @if($delivery->status === 'validated')<x-badge tone="brand">Validée</x-badge>
                @else<x-badge tone="draft">Brouillon</x-badge>@endif
            </div>
        </div>
        <div><p class="text-[11px] text-slate-400 uppercase">Avis de disponibilité</p><p class="text-slate-900 mt-0.5">{{ optional($delivery->availability_notified_date)->format('d/m/Y') ?? '—' }}</p></div>
        <div><p class="text-[11px] text-slate-400 uppercase">Lieu de livraison</p><p class="text-slate-900 mt-0.5">{{ $delivery->delivery_place ?? '—' }}</p></div>
        <div><p class="text-[11px] text-slate-400 uppercase">Réceptionné par</p><p class="text-slate-900 mt-0.5">{{ optional($delivery->receiver)->name ?? '—' }}</p></div>
        <div><p class="text-[11px] text-slate-400 uppercase">Validé par</p><p class="text-slate-900 mt-0.5">{{ optional($delivery->validator)->name ?? '—' }}</p></div>
        <div>
            <p class="text-[11px] text-slate-400 uppercase">Véhicule créé</p>
            <p class="text-slate-900 mt-0.5">
                @if($delivery->vehicle)
                    <span class="font-mono text-[12px]">{{ $delivery->vehicle->chassis_number }}</span>
                    <x-badge tone="brand">{{ $delivery->vehicle->current_status ?: $delivery->vehicle->status }}</x-badge>
                @else—@endif
            </p>
        </div>
    </div>
</div>

{{-- Checklist CDC --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="p-5 bg-white rounded-lg border border-slate-200">
        <p class="text-[13px] font-semibold text-slate-900 mb-3">CT-F07-02 — Documents administratifs</p>
        @if(empty($missingDocs))
            <div class="text-[13px] text-emerald-700">✅ Tous les documents obligatoires sont présents.</div>
        @else
            <ul class="text-[13px] text-rose-700 space-y-1">
            @foreach($missingDocs as $label)<li>❌ {{ $label }} manquant</li>@endforeach
            </ul>
        @endif
    </div>
    <div class="p-5 bg-white rounded-lg border border-slate-200">
        <p class="text-[13px] font-semibold text-slate-900 mb-3">CT-F07-03 — Vues photographiques F09</p>
        @if(empty($missingPhotos))
            <div class="text-[13px] text-emerald-700">✅ Les 6 vues obligatoires sont renseignées.</div>
        @else
            <ul class="text-[13px] text-rose-700 space-y-1">
            @foreach($missingPhotos as $label)<li>❌ {{ $label }} manquant</li>@endforeach
            </ul>
        @endif
    </div>
</div>

{{-- Contrôle de conformité --}}
<div class="mb-8 p-5 bg-white rounded-lg border border-slate-200">
    <div class="flex items-center justify-between mb-3">
        <p class="text-[13px] font-semibold text-slate-900">Contrôle de conformité (réel vs commande vs grille)</p>
        <div class="flex gap-2">
            @if($variances['has_blocker'] ?? false)<x-badge tone="danger">Bloquant</x-badge>@endif
            @if($variances['has_major'] ?? false)<x-badge tone="warning">Majeur</x-badge>@endif
            @if($variances['has_minor'] ?? false)<x-badge tone="info">Mineur</x-badge>@endif
            @if(!$hasVariance)<x-badge tone="brand">Conforme</x-badge>@endif
        </div>
    </div>
    @if($hasVariance)
        <div class="text-[12px] text-amber-700 bg-amber-50 border border-amber-200 rounded px-3 py-2 mb-3">
            CT-F07-04 : au moins un écart détecté. Vous devez ouvrir une réserve avant de valider.
        </div>
    @endif
</div>

{{-- Réserves --}}
<div class="mb-8 p-5 bg-white rounded-lg border border-slate-200">
    <div class="flex items-center justify-between mb-3">
        <p class="text-[13px] font-semibold text-slate-900">Réserves ({{ $delivery->reserves->count() }})</p>
        @if($delivery->status === 'draft')
            <a href="{{ route('f07.reserves.create', $delivery) }}" class="rounded-full text-[12px] bg-amber-500 text-white px-3 py-1 hover:bg-amber-600">+ Nouvelle réserve</a>
        @endif
    </div>
    @forelse($delivery->reserves as $r)
        <div class="border-l-4 {{ $r->severity === 'blocker' ? 'border-rose-500' : ($r->severity === 'major' ? 'border-amber-500' : 'border-slate-300') }} pl-3 py-2 mb-2">
            <div class="flex items-center gap-2 text-[13px]">
                <x-badge tone="{{ $r->severity === 'blocker' ? 'danger' : ($r->severity === 'major' ? 'warning' : 'info') }}">{{ ucfirst($r->severity) }}</x-badge>
                @if($r->status === 'lifted')<x-badge tone="brand">Levée {{ optional($r->lifted_at)->format('d/m/Y') }}</x-badge>@else<x-badge tone="warning">Ouverte</x-badge>@endif
            </div>
            <div class="text-[13px] text-slate-700 mt-1">{{ $r->description }}</div>
        </div>
    @empty
        <p class="text-[12px] text-slate-500">Aucune réserve.</p>
    @endforelse
</div>

{{-- Dommages --}}
<div class="mb-8 p-5 bg-white rounded-lg border border-slate-200">
    <div class="flex items-center justify-between mb-3">
        <p class="text-[13px] font-semibold text-slate-900">Dommages physiques ({{ $delivery->damages->count() }})</p>
        @if($delivery->status === 'draft')
        <form method="POST" action="{{ route('f07.damages.store', $delivery) }}" class="flex gap-2 items-end text-[12px]">
            @csrf
            <select name="location" required class="border border-slate-200 rounded px-2 py-1">
                @foreach(['front'=>'Avant','rear'=>'Arrière','left_side'=>'Gauche','right_side'=>'Droit','roof'=>'Toit','interior'=>'Intérieur','engine'=>'Moteur','wheels'=>'Roues','other'=>'Autre'] as $k=>$v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
            <select name="severity" required class="border border-slate-200 rounded px-2 py-1">
                @foreach(['scratch'=>'Rayure','dent'=>'Choc','crack'=>'Fissure','broken'=>'Cassé','missing_part'=>'Pièce manquante','other'=>'Autre'] as $k=>$v)
                    <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
            <input type="text" name="description" required minlength="5" placeholder="Description…" class="border border-slate-200 rounded px-2 py-1 w-64">
            <input type="text" name="photo_paths[]" required placeholder="photo.jpg" class="border border-slate-200 rounded px-2 py-1 font-mono">
            <button class="rounded-full bg-rose-500 text-white px-3 py-1 hover:bg-rose-600">+</button>
        </form>
        @endif
    </div>
    @forelse($delivery->damages as $d)
        <div class="border border-slate-200 rounded p-3 mb-2 text-[13px]">
            <div class="flex items-center gap-2">
                <x-badge tone="danger">{{ ucfirst($d->severity) }}</x-badge>
                <span class="text-slate-500">{{ $d->location }}</span>
                <span class="text-slate-500">— {{ count((array)$d->photo_paths) }} photo(s)</span>
            </div>
            <div class="text-slate-700 mt-1">{{ $d->description }}</div>
        </div>
    @empty
        <p class="text-[12px] text-slate-500">Aucun dommage.</p>
    @endforelse
</div>

@endsection
