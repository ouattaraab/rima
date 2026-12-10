@extends('layouts.app')

@section('title', 'Assurances')
@section('header', 'Assurances')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.insurances',
    'titre' => 'Compagnies d’assurance',
    'description' => 'Assureurs du parc automobile.',
    'ajouter' => 'Ajouter une compagnie',
    'modifier' => 'Modifier la compagnie',
    'vide' => 'Aucune compagnie',
    'export' => true,
    'titreImport' => 'Importer des compagnies d’assurance',
    'aideImport' => 'Fichier Excel (.xlsx, .xls) ou CSV contenant une colonne <strong>Nom</strong>.',
])
@endsection
