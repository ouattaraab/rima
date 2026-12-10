@extends('layouts.app')

@section('title', 'Reporter ' . $request->request_number)
@section('header', 'Reporter la demande')

@section('content')
<x-page-header title="Reporter la demande {{ $request->request_number }}" description="La demande sera automatiquement remise à l'ordre du jour à la date de réexamen (RG-F03-09)." :back="route('f03.show', $request)" />

<div class="mx-auto max-w-2xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Report impossible">{{ $errors->first() }}</x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('f03.report', $request) }}" class="space-y-5">
        @csrf

        <x-input name="reexamination_date" label="Date de réexamen" type="date" :value="old('reexamination_date')" required />

        <x-textarea name="motif" label="Motif du report" rows="5" required minlength="10" :value="old('motif')" />

        <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-200">
            <x-btn variant="secondary" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="clock-01">Reporter</x-btn>
        </div>
    </form>
</div>
@endsection
