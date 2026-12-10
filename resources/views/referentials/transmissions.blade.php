@extends('layouts.app')

@section('title', 'Transmissions')
@section('header', 'Transmissions')

@section('content')
@include('referentials._simple', [
    'base' => 'referentials.transmissions',
    'titre' => 'Transmissions',
    'description' => 'Manuelle, automatique…',
    'ajouter' => 'Ajouter une transmission',
    'modifier' => 'Modifier la transmission',
    'vide' => 'Aucune transmission',
    'date' => true,
])
@endsection
