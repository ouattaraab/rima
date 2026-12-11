@extends('layouts.app')

@section('title', 'Validation DBCG ' . $request->request_number)
@section('header', 'Validation DBCG')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Validation DBCG — ' . $request->request_number" :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($requiresDcgfl)
        <x-alert type="warning" title="Co-validation DCGFL après votre décision">
            @if ($request->need_type === 'renouvellement_anticipe')
                Renouvellement anticipé : la co-validation DCGFL est obligatoire, quel que soit le montant. La ligne de programme n’est créée qu’après.
            @else
                La ligne de programme n’est créée qu’après la co-validation DCGFL.
            @endif
        </x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="danger" title="Validation impossible">{{ $errors->first() }}</x-alert>
    @endif

    <x-card>
        <dl class="prima-dl">
            <div><dt>Demandeur</dt><dd>{{ $request->creator?->full_name ?: '—' }} ({{ $request->requesting_direction }})</dd></div>
            <div><dt>Nature / Catégorie</dt><dd>{{ $request->nature === 'Vehicule' ? 'Véhicule' : $request->nature }} / {{ $request->category_code }}</dd></div>
            <div><dt>Enveloppe</dt><dd class="font-bold">{{ number_format((float) $request->unit_estimate * (int) $request->quantity, 0, ',', ' ') }} FCFA</dd></div>
        </dl>
    </x-card>

    <form method="POST" action="{{ route('f03.validate.dbcg', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <x-textarea name="motif" label="Motif de validation" rows="3" required minlength="10" placeholder="Ex. : besoin justifié, enveloppe compatible avec la réserve budgétaire" :value="old('motif')" />
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="tick-02">Valider la demande</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
