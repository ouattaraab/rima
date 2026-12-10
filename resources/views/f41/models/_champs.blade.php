{{-- Champs communs d'un modèle (création, modification, substitution).
     $source : modèle servant de valeurs par défaut (ou null)
     $obligatoire : champs requis · $codeFige : code non modifiable
     $datePrix : date du prix proposée par défaut --}}
<x-card title="Identification">
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        @if($codeFige)
            <x-form-field label="Code" help="Le code ne peut pas être modifié.">
                <input type="text" value="{{ $source->code }}" disabled class="font-mono">
            </x-form-field>
        @else
            <x-input name="code" :label="$libelleCode ?? 'Code'" :required="true" maxlength="50" help="Unique, jamais réutilisé." />
        @endif
        <x-select name="nature" label="Nature" :required="$obligatoire">
            @if(!$source)<option value="">Choisir…</option>@endif
            <option value="Vehicule" @selected(old('nature', $source?->nature) === 'Vehicule')>Véhicule</option>
            <option value="Moto" @selected(old('nature', $source?->nature) === 'Moto')>Moto</option>
        </x-select>
        <x-input name="category_code" label="Catégorie" :value="old('category_code', $source?->category_code)" :required="$obligatoire" maxlength="50" placeholder="ex. SUV, BERLINE, UTILITAIRE" />
        <x-input name="usage" label="Usage" :value="old('usage', $source?->usage)" maxlength="100" />
    </div>
</x-card>

<x-card title="Marque et modèle">
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <x-input name="brand" label="Marque" :value="old('brand', $source?->brand)" :required="$obligatoire" maxlength="100" />
        <x-input name="model" label="Modèle" :value="old('model', $source?->model)" :required="$obligatoire" maxlength="100" />
        <x-input name="version" label="Version" :value="old('version', $source?->version)" maxlength="100" />
    </div>
</x-card>

<x-card title="Prix, garantie et délai">
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <x-input name="reference_price" type="number" step="0.01" min="0" label="Prix de référence (FCFA HT)" :value="old('reference_price', $source?->reference_price)" :required="$obligatoire" />
        <x-input name="price_date" type="date" label="Date du prix" :value="old('price_date', $datePrix)" :required="$obligatoire" />
        <x-input name="delivery_lead_weeks" type="number" min="0" label="Délai de livraison (semaines)" :value="old('delivery_lead_weeks', $source?->delivery_lead_weeks)" />
        <x-input name="warranty_duration_months" type="number" min="0" label="Garantie (mois)" :value="old('warranty_duration_months', $source?->warranty_duration_months)" />
        <x-input name="warranty_km" type="number" min="0" label="Garantie (km)" :value="old('warranty_km', $source?->warranty_km)" />
    </div>
</x-card>
