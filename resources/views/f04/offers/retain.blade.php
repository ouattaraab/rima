@extends('layouts.app')

@section('title', 'Retenir une offre')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Retenir cette offre" description="Modèle soumis à la séance de validation DLA, DCGFL et DBCG." :back="route('f04.show', $sourcing)" />

    <div class="space-y-4">
        @if ($errors->any())
            <x-alert type="danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
        @endif

        <x-card>
            <dl class="prima-dl">
                <div><dt>Modèle budgété</dt><dd class="font-mono">{{ $sourcing->budgeted_model_code ?? '—' }}</dd></div>
                <div><dt>Modèle proposé</dt><dd class="font-mono">{{ $offer->model_code }}</dd></div>
                <div><dt>Concessionnaire</dt><dd>{{ $offer->options_json['dealer_name'] ?? '—' }}</dd></div>
                <div><dt>Prix HT</dt><dd>{{ number_format((float) $offer->price_ht, 0, ',', ' ') }} FCFA</dd></div>
            </dl>
        </x-card>

        @if ($isModelChange)
            <x-alert type="warning">Le modèle proposé diffère du modèle budgété : un motif est obligatoire.</x-alert>
        @endif

        <form method="POST" action="{{ route('f04.offers.retain', [$sourcing, $offer]) }}" class="space-y-4">
            @csrf

            @if ($isModelChange)
                <x-card title="Motif du changement">
                    <div class="space-y-3">
                        <x-select name="change_motif_code" label="Motif" required placeholder="— Choisir —">
                            @foreach ($motifs as $code => $label)
                                <option value="{{ $code }}" @selected(old('change_motif_code') === $code)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                        <x-textarea name="change_motif" label="Précisions (facultatif)" rows="2" :value="old('change_motif')" />
                    </div>
                </x-card>
            @else
                <p class="text-[13px] text-slate-500">Le modèle retenu correspond au modèle budgété : aucun motif à saisir.</p>
            @endif

            <div class="flex items-center justify-end gap-2">
                <x-btn variant="outline" :href="route('f04.show', $sourcing)">Annuler</x-btn>
                <x-btn type="submit" icon="checkmark-circle-02">Retenir cette offre</x-btn>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
