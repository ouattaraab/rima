@extends('layouts.app')

@section('title', 'Types de carburant')
@section('header', 'Types de carburant')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.fuel-types',
    'titre' => 'Types de carburant',
    'description' => 'Essence, diesel, électrique…',
    'ajouter' => 'Ajouter un carburant',
    'modifier' => 'Modifier le type de carburant',
    'vide' => 'Aucun type de carburant',
    'date' => true,
])
@endsection
