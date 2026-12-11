@extends('layouts.app')

@section('title', 'Import CSV des référentiels')
@section('header', 'Import CSV des référentiels')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header title="Importer des valeurs" description="Les contrôles sont les mêmes qu'à la saisie, ligne par ligne." :back="route('f42.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f42.import.template')">Télécharger le modèle</x-btn>
    </x-slot>
</x-page-header>

<div class="space-y-4">
    @if(session('import_errors'))
        <x-alert type="danger" title="Aucune ligne n'a été importée">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach(session('import_errors') as $e)
                    <li>{{ preg_replace('/(CT|RG)-F\d+-\d+\s*:\s*/', '', $e) }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if($errors->any())
        <x-alert type="danger" title="Fichier refusé">{{ $errors->first() }}</x-alert>
    @endif

    <x-card title="Format attendu" description="Séparateur « ; », encodage UTF-8.">
        <code class="block text-[12px] text-slate-700 break-all">{{ implode(';', $template) }}</code>
    </x-card>

    <form method="POST" action="{{ route('f42.import.run') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <x-card title="Fichier">
            <div class="space-y-3">
                <x-form-field label="Fichier CSV" :required="true" help="10 Mo maximum. Une seule erreur annule tout l'import.">
                    <input type="file" name="csv_file" required accept=".csv,.txt" class="w-full text-[13px]">
                </x-form-field>
                <x-checkbox name="dry_run" label="Simulation : vérifier le fichier sans rien enregistrer" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f42.index')">Annuler</x-btn>
            <x-btn type="submit" icon="upload-02">Importer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
