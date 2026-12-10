@extends('layouts.app')

@section('title', 'F42 - Import CSV')
@section('header', 'Import CSV des valeurs référentielles')

@section('content')
<div>
    <x-page-header title="Import CSV — valeurs référentielles"
                   description="Déroulement §23 : import avec les mêmes contrôles qu'à la saisie, ligne par ligne." />

    <div class="mx-auto max-w-3xl">
        <div class="rounded-lg bg-indigo-50 border border-indigo-200 p-4 mb-4 text-[12px] text-indigo-900">
            <strong>Format CSV</strong> (séparateur <code>;</code>, BOM UTF-8 accepté). Entêtes attendus :
            <div class="font-mono text-[11px] mt-1 text-indigo-800">{{ implode(';', $template) }}</div>
            <a href="{{ route('f42.import.template') }}" class="inline-block mt-2 text-indigo-700 hover:underline">Télécharger un modèle →</a>
        </div>

        @if(session('error'))
            <div class="rounded-lg bg-rose-50 border border-rose-200 p-3 text-[12px] text-rose-800 mb-3">{{ session('error') }}</div>
            @if(session('import_errors'))
                <ul class="list-disc list-inside text-[11px] text-rose-700 mb-4">
                    @foreach(session('import_errors') as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            @endif
        @endif

        @if(session('success'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-[12px] text-emerald-800 mb-3">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('f42.import.run') }}" enctype="multipart/form-data" class="space-y-4 border rounded-lg p-5 bg-white">
            @csrf
            <div>
                <label class="block text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1.5">Fichier CSV <span class="text-red-500">*</span></label>
                <input type="file" name="csv_file" required accept=".csv,.txt" class="w-full text-[13px]">
                <p class="mt-1 text-[11px] text-slate-500">Max 10 Mo. Les erreurs rollback l'intégralité de l'import.</p>
            </div>

            <label class="flex items-center gap-2 text-[12px] text-slate-700">
                <input type="checkbox" name="dry_run" value="1">
                Dry-run (valider sans écrire en base)
            </label>

            <div class="flex gap-2">
                <button type="submit" class="rounded-full bg-emerald-600 text-white text-[13px] font-medium px-4 py-2">Importer</button>
                <a href="{{ route('f42.index') }}" class="rounded-full border border-slate-200 text-[13px] text-slate-600 px-4 py-2">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
