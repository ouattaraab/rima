@extends('layouts.app')

@section('title', 'Nouveau financement')
@section('header', 'Financement')

@section('content')
<div class="mx-auto max-w-5xl">
<div x-data="{ mode: '{{ old('mode', $defaultMode) }}', defaultMode: '{{ $defaultMode }}' }">
    <x-page-header :title="'Nouveau financement — commande ' . $order->order_number" description="Mode de financement et paramètres initiaux." :back="route('f05.show', $order)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f06.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">

        <x-card title="Mode de financement" :description="'Mode par défaut pour cette commande : ' . ($defaultMode === 'funds_own' ? 'Fonds propres' : 'Crédit-bail')">
            <div class="flex flex-wrap gap-5">
                <label class="flex items-center gap-2 text-[13px] text-slate-700 cursor-pointer">
                    <input type="radio" name="mode" value="funds_own" x-model="mode" class="accent-[#2DB56B]"> Fonds propres (J@DE)
                </label>
                <label class="flex items-center gap-2 text-[13px] text-slate-700 cursor-pointer">
                    <input type="radio" name="mode" value="credit_bail" x-model="mode" class="accent-[#2DB56B]"> Crédit-bail (banque)
                </label>
            </div>
        </x-card>

        <div x-show="mode === 'credit_bail'" x-cloak>
            <x-card title="Paramètres du crédit-bail">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <x-select name="bank_id" label="Banque" placeholder="— Sélectionner une banque —">
                        @foreach ($banks as $b)
                            <option value="{{ $b->id }}" @selected(old('bank_id') === $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="financing_duration_months" label="Durée (mois)" type="number" :value="old('financing_duration_months', $creditBailDuration)" min="1" max="120" :help="'Valeur par défaut : ' . $creditBailDuration . ' mois.'" />
                </div>
            </x-card>
        </div>

        <div x-show="mode !== defaultMode" x-cloak>
            <x-card title="Dérogation" description="Le mode choisi diffère du mode par défaut.">
                <x-textarea name="derogation_motif" label="Motif de la dérogation" rows="2" placeholder="Pourquoi dérogez-vous au mode par défaut ?" />
            </x-card>
        </div>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f05.show', $order)">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Créer le financement</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
