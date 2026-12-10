@extends('layouts.app')

@section('title', 'Marques')
@section('header', 'Marques')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.brands',
    'titre' => 'Marques',
    'description' => 'Marques de véhicules.',
    'ajouter' => 'Ajouter une marque',
    'modifier' => 'Modifier la marque',
    'vide' => 'Aucune marque',
    'date' => true,
    'export' => true,
    'titreImport' => 'Importer des marques',
    'aideImport' => 'Fichier Excel (.xlsx, .xls) ou CSV contenant une colonne <strong>Nom</strong>.',
])
@endsection
