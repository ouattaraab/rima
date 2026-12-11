@extends('layouts.app')

@section('title', 'Reporter DCGFL ' . $request->request_number)
@section('header', 'Reporter la demande (DCGFL)')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Reporter la demande ' . $request->request_number" description="Décision de la DCGFL. La demande reviendra à l’ordre du jour à la date de réexamen." :back="route('f03.show', $request)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Report impossible">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ route('f03.report.dcgfl', $request) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-input name="reexamination_date" label="Date de réexamen" type="date" :value="old('reexamination_date')" required class="sm:max-w-xs" />
                <x-textarea name="motif" label="Motif du report" rows="3" required minlength="10" :value="old('motif')" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="clock-01">Reporter</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
