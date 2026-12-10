@extends('layouts.app')

@section('title', "Valider programme {$program->exercise_year}")
@section('header', "Valider programme {$program->exercise_year}")

@section('content')
<x-page-header title="Valider le programme {{ $program->exercise_year }}" description="Validation définitive — RG-F01-08." :back="route('f01.show', $program)" />

<div class="mx-auto max-w-4xl">
    @if ($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-[13px] text-slate-700 leading-relaxed">
        <strong class="text-amber-700">Attention (RG-F01-08) :</strong>
        une fois validé, le programme passe en <code class="text-[12px] bg-amber-100 px-1">validated</code>, ses lignes passent de <code class="text-[12px] bg-amber-100 px-1">draft</code> à <code class="text-[12px] bg-amber-100 px-1">planned</code> et ne pourront plus être modifiées librement. Toute correction ultérieure passera par un processus de dérogation tracé.
    </div>

    <form method="POST" action="{{ route('f01.validate', $program) }}" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Notes & confirmation</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Commentaire libre et confirmation obligatoire.</p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <x-textarea name="notes" label="Notes de validation (optionnel)" rows="3" />
                <x-checkbox name="confirmation" value="1" label="Je confirme la validation du programme {{ $program->exercise_year }}" required />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f01.show', $program)">Annuler</x-btn>
            <x-btn type="submit" icon="tick-02">Valider définitivement</x-btn>
        </div>
    </form>
</div>
@endsection
