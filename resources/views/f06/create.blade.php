@extends('layouts.app')

@section('title', 'Nouveau financement')
@section('header', 'Financement')

@section('content')
<div class="mx-auto max-w-4xl" x-data="{ mode: '{{ $defaultMode }}', defaultMode: '{{ $defaultMode }}' }">
    <x-page-header title="Nouveau financement — commande {{ $order->order_number }}" description="Choix du mode de financement et paramètres initiaux." back="{{ route('f05.show', $order) }}" />

    @if($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f06.store') }}" class="space-y-0">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Mode de financement</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Mode par défaut pour cette commande : <strong class="text-slate-700">{{ $defaultMode === 'funds_own' ? 'Fonds propres' : 'Crédit-bail' }}</strong> (RG-F06-01).</p>
            </div>
            <div class="lg:col-span-2 flex flex-col gap-3">
                <label class="flex items-center gap-2 text-[13px] text-slate-700">
                    <input type="radio" name="mode" value="funds_own" x-model="mode" class="accent-[#2DB56B]"> Fonds propres (J@DE)
                </label>
                <label class="flex items-center gap-2 text-[13px] text-slate-700">
                    <input type="radio" name="mode" value="credit_bail" x-model="mode" class="accent-[#2DB56B]"> Crédit-bail (banque)
                </label>
            </div>
        </div>

        <div x-show="mode === 'credit_bail'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Paramètres crédit-bail</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Banque partenaire et durée de l'engagement.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="bank_id" label="Banque" placeholder="— Sélectionner une banque —" class="sm:col-span-2">
                    @foreach($banks as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                </x-select>
                <x-input name="financing_duration_months" label="Durée (mois)" type="number" :value="$creditBailDuration" min="1" max="120" :help="'Valeur par défaut PRM-07 : ' . $creditBailDuration . ' mois.'" />
            </div>
        </div>

        <div x-show="mode !== defaultMode" x-cloak class="py-6">
            <div class="border-l-4 border-amber-500 bg-amber-50/40 p-4">
                <x-textarea name="derogation_motif" label="Motif de dérogation (RG-F06-01)" rows="3" placeholder="Pourquoi dérogez-vous au mode par défaut ?" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f05.show', $order) }}">Annuler</x-btn>
            <x-btn type="submit" icon="plus-sign">Créer le financement</x-btn>
        </div>
    </form>
</div>
@endsection
