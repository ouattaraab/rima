@extends('layouts.app')

@section('title', 'Banques')
@section('header', 'Banques')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.banks',
    'titre' => 'Banques',
    'description' => 'Banques utilisées pour le financement.',
    'ajouter' => 'Ajouter une banque',
    'modifier' => 'Modifier la banque',
    'vide' => 'Aucune banque',
])
@endsection
