@extends('layouts.app')

@section('title', 'Statuts véhicule')
@section('header', 'Statuts véhicule')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.vehicle-statuses',
    'titre' => 'Statuts véhicule',
    'description' => 'En service, en panne, réformé…',
    'ajouter' => 'Ajouter un statut',
    'modifier' => 'Modifier le statut',
    'vide' => 'Aucun statut',
    'date' => true,
])
@endsection
