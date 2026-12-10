@extends('layouts.app')

@section('title', 'Types de contrat')
@section('header', 'Types de contrat')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.contract-types',
    'titre' => 'Types de contrat',
    'description' => 'Modes d’acquisition : leasing, achat direct…',
    'ajouter' => 'Ajouter un type',
    'modifier' => 'Modifier le type de contrat',
    'vide' => 'Aucun type de contrat',
    'date' => true,
])
@endsection
