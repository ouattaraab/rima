@extends('layouts.app')

@section('title', 'Couleurs')
@section('header', 'Couleurs')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.colors',
    'titre' => 'Couleurs',
    'description' => 'Couleurs des véhicules.',
    'ajouter' => 'Ajouter une couleur',
    'modifier' => 'Modifier la couleur',
    'vide' => 'Aucune couleur',
    'date' => true,
])
@endsection
