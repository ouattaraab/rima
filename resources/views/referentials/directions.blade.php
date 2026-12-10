@extends('layouts.app')

@section('title', 'Directions')
@section('header', 'Directions')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.directions',
    'titre' => 'Directions',
    'description' => 'Directions de l’organisation.',
    'ajouter' => 'Ajouter une direction',
    'modifier' => 'Modifier la direction',
    'vide' => 'Aucune direction',
    'code' => true,
    'export' => true,
    'titreImport' => 'Importer des directions',
    'aideImport' => 'Fichier Excel (.xlsx, .xls) ou CSV contenant les colonnes <strong>Code</strong> et <strong>Nom</strong>.',
])
@endsection
