@extends('layouts.app')

@section('title', 'Validation DBCG ' . $request->request_number)
@section('header', 'Validation DBCG')

@section('content')
<x-page-header title="Validation DBCG — {{ $request->request_number }}" :back="route('f03.show', $request)" />

<div class="mx-auto max-w-3xl">
    @if ($requiresDcgfl)
        <div class="mb-4">
            <x-alert type="warning" title="Co-validation DCGFL requise après votre décision">
                @if ($request->need_type === 'renouvellement_anticipe')
                    Renouvellement anticipé : co-validation DCGFL <strong>inconditionnelle</strong>, quel que soit le montant (RG-F02-06). La ligne de programme ne sera créée qu'après co-validation (RG-F03-10).
                @else
                    Montant au-delà du seuil PRM-18 : une co-validation DCGFL sera nécessaire avant création de la ligne de programme (RG-F03-10).
                @endif
            </x-alert>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Validation impossible">
                {{ $errors->first() }}
            </x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('f03.validate.dbcg', $request) }}" class="space-y-5">
        @csrf

        <div class="p-5 text-[13px] space-y-2">
            <p><span class="text-slate-500">Demandeur :</span> <strong class="text-slate-900">{{ $request->creator?->full_name ?: '—' }}</strong> ({{ $request->requesting_direction }})</p>
            <p><span class="text-slate-500">Nature / Catégorie :</span> <strong class="text-slate-900">{{ $request->nature }} / {{ $request->category_code }}</strong></p>
            <p><span class="text-slate-500">Enveloppe :</span> <strong class="text-slate-900 font-mono">{{ number_format((float) $request->unit_estimate * (int) $request->quantity, 0, ',', ' ') }} FCFA</strong></p>
        </div>

        <x-textarea name="motif" label="Motif de validation" rows="4" required minlength="10" placeholder="ex: Besoin justifié, enveloppe compatible avec la réserve budgétaire..." :value="old('motif')" />

        <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-200">
            <x-btn variant="secondary" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="tick-02">Valider la demande</x-btn>
        </div>
    </form>
</div>
@endsection
