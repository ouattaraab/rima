@extends('layouts.app')

@section('title', "Valider programme {$program->exercise_year}")
@section('header', "Valider programme {$program->exercise_year}")

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Valider le programme ' . $program->exercise_year" description="Validation définitive." :back="route('f01.show', $program)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Veuillez corriger les erreurs">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    <x-alert type="warning" title="Après validation">
        Le programme passe à l’état « Validé » et ses lignes à l’état « Planifiée ». Elles ne pourront plus être modifiées librement :
        toute correction passera par une révision tracée.
    </x-alert>

    <form method="POST" action="{{ route('f01.validate', $program) }}" class="space-y-4">
        @csrf

        <x-card>
            <div class="space-y-3">
                <x-textarea name="notes" label="Notes de validation (facultatif)" rows="3" />
                <x-checkbox name="confirmation" value="1" :label="'Je confirme la validation du programme ' . $program->exercise_year" required />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f01.show', $program)">Annuler</x-btn>
            <x-btn type="submit" icon="tick-02">Valider définitivement</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
