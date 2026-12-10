@extends('layouts.app')

@section('title', 'Modifier sourcing')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Modifier le sourcing" description="Mise à jour des informations de livraison et des commentaires." back="{{ route('f04.show', $sourcing) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('f04.update', $sourcing) }}" class="space-y-0">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Livraison et notes</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Information communiquée par le concessionnaire retenu.</p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <x-input name="announced_delivery_date" label="Date de livraison annoncée" type="date" :value="old('announced_delivery_date', optional($sourcing->announced_delivery_date)->format('Y-m-d'))" />

                <x-textarea name="comparison_notes" label="Notes de comparaison" rows="4" :value="old('comparison_notes', $sourcing->comparison_notes)" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f04.show', $sourcing) }}">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
@endsection
