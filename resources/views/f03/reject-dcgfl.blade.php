@extends('layouts.app')

@section('title', 'Rejeter DCGFL ' . $request->request_number)
@section('header', 'Rejeter la demande (DCGFL)')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Rejeter la demande ' . $request->request_number" description="Décision de la DCGFL." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Rejet impossible">{{ $errors->first() }}</x-alert>
    @endif

    <x-alert type="warning" title="Décision définitive">
        Demande validée par la DBCG le {{ $request->dbcg_decision_date?->format('d/m/Y') }}. Une fois rejetée, elle est conservée en lecture seule et le motif est envoyé au gestionnaire DBCG.
    </x-alert>

    <form method="POST" action="{{ route('f03.reject.dcgfl', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-textarea name="motif" label="Motif du rejet" rows="3" required minlength="10" :value="old('motif')" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" variant="danger" icon="cancel-01">Rejeter définitivement</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
