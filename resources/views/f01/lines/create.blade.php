@extends('layouts.app')

@section('title', 'Ajouter une ligne')
@section('header', 'Ajouter une ligne')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header title="Ajouter une ligne" :description="'Programme ' . $program->exercise_year" :back="route('f01.show', $program)" />

<div>
    @include('f01.lines._form', [
        'program' => $program,
        'line' => null,
        'action' => route('f01.lines.store', $program),
        'method' => 'POST',
    ])
</div>
</div>
@endsection
