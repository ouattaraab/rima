@extends('layouts.app')

@section('title', 'Types de véhicule')
@section('header', 'Types de véhicule')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.vehicle-types',
    'titre' => 'Types de véhicule',
    'description' => 'Auto, moto, engin…',
    'ajouter' => 'Ajouter un type',
    'modifier' => 'Modifier le type de véhicule',
    'vide' => 'Aucun type de véhicule',
    'date' => true,
])
@endsection
