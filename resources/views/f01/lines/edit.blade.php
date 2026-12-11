@extends('layouts.app')

@section('title', 'Modifier une ligne')
@section('header', 'Modifier une ligne')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Modifier la ligne ' . $line->equipment_code" :description="'Programme ' . $program->exercise_year" :back="route('f01.show', $program)" />

<div>
    @include('f01.lines._form', [
        'program' => $program,
        'line' => $line,
        'action' => route('f01.lines.update', ['program' => $program, 'line' => $line]),
        'method' => 'PUT',
    ])
</div>
</div>
@endsection
