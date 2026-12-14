@extends('layouts.app')

@section('title', 'Import carburant')
@section('header', 'Import de donnees carburant')

@section('content')
<div class="space-y-5">
    <x-page-header title="Import de donnees carburant" :back="route('fuel.index')" />

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Formulaire d'import --}}
        <div class="border-t border-dashed border-slate-200 pt-5">
            <h3 class="text-[14px] font-semibold text-slate-800 mb-4">Importer un fichier</h3>

            <form method="POST" action="{{ route('fuel.import.process') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <x-input name="source" label="Nom du fournisseur" placeholder="Ex: Total CI, Vivo Energy..." />

                <x-form-field label="Fichier Excel ou CSV" for="file" required help="Formats acceptes : .xlsx, .xls, .csv (max 10 Mo)">
                    <input type="file" name="file" id="file" accept=".xlsx,.xls,.csv" required class="filter-input block w-full">
                    @error('file') <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p> @enderror
                </x-form-field>

                <x-btn type="submit" variant="primary" class="w-full">Lancer l'import</x-btn>
            </form>

            @if(session('import_result'))
            @php $result = session('import_result'); @endphp
            <div class="mt-5 pt-5 border-t border-slate-200">
                <h4 class="text-[13px] font-semibold text-slate-800 mb-2">Resultat de l'import</h4>
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-[13px]">
                        <span class="w-3 h-3 bg-emerald-500 rounded-full"></span>
                        <span class="text-slate-700"><strong>{{ $result['imported'] }}</strong> enregistrement(s) importe(s)</span>
                    </div>
                    @if($result['skipped'] > 0)
                    <div class="flex items-center gap-2 text-[13px]">
                        <span class="w-3 h-3 bg-amber-500 rounded-full"></span>
                        <span class="text-slate-700"><strong>{{ $result['skipped'] }}</strong> ligne(s) ignoree(s)</span>
                    </div>
                    @endif
                </div>

                @if(!empty($result['errors']))
                <div class="mt-3 bg-rose-50 border border-rose-200 p-3 max-h-48 overflow-y-auto">
                    <p class="text-[11px] font-semibold text-rose-700 mb-1">Erreurs :</p>
                    @foreach($result['errors'] as $error)
                        <p class="text-[11px] text-rose-600">{{ $error }}</p>
                    @endforeach
                </div>
                @endif
            </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Format attendu</h3>
                <p class="text-[13px] text-slate-600 mb-3">Le fichier Excel doit contenir les colonnes suivantes (en-tete obligatoire) :</p>
                <div class="overflow-x-auto">
                    <table class="text-[11px] w-full">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-2 py-1.5 text-left font-semibold text-slate-600">Colonne</th>
                                <th class="px-2 py-1.5 text-left font-semibold text-slate-600">Obligatoire</th>
                                <th class="px-2 py-1.5 text-left font-semibold text-slate-600">Exemple</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr><td class="px-2 py-1.5 font-medium">immatriculation</td><td class="px-2 py-1.5 text-rose-500">Oui</td><td class="px-2 py-1.5 text-slate-500">1234 AB 01</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">date_plein</td><td class="px-2 py-1.5 text-rose-500">Oui</td><td class="px-2 py-1.5 text-slate-500">15/03/2026</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">type_carburant</td><td class="px-2 py-1.5 text-slate-500">Non</td><td class="px-2 py-1.5 text-slate-500">Gasoil</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">source</td><td class="px-2 py-1.5 text-slate-500">Non</td><td class="px-2 py-1.5 text-slate-500">station_externe</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">quantite_litres</td><td class="px-2 py-1.5 text-rose-500">Oui</td><td class="px-2 py-1.5 text-slate-500">45.50</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">prix_unitaire</td><td class="px-2 py-1.5 text-slate-500">Non</td><td class="px-2 py-1.5 text-slate-500">615</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">montant_total</td><td class="px-2 py-1.5 text-slate-500">Non</td><td class="px-2 py-1.5 text-slate-500">27 982</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">kilometrage</td><td class="px-2 py-1.5 text-slate-500">Non</td><td class="px-2 py-1.5 text-slate-500">45 230</td></tr>
                            <tr><td class="px-2 py-1.5 font-medium">station</td><td class="px-2 py-1.5 text-slate-500">Non</td><td class="px-2 py-1.5 text-slate-500">Total Cocody</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if($recentImports->isNotEmpty())
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Derniers imports</h3>
                <div class="space-y-2">
                    @foreach($recentImports as $imp)
                    <div class="flex items-center justify-between text-[12px] py-2 border-b border-slate-100 last:border-0">
                        <div>
                            <p class="font-medium text-slate-800">{{ $imp->filename }}</p>
                            <p class="text-slate-500">{{ $imp->created_at->format('d/m/Y H:i') }} par {{ $imp->importer->full_name ?? '-' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-emerald-600 font-medium">{{ $imp->success_count }}</span>
                            @if($imp->error_count > 0)
                                / <span class="text-rose-500">{{ $imp->error_count }} err.</span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
