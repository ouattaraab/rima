@extends('layouts.app')

@section('title', 'Modifier l\'offre')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Modifier l'offre" description="Mise à jour de l'offre et de ses pièces jointes." :back="route('f04.show', $sourcing)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f04.offers.update', [$sourcing, $offer]) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')

        <x-card title="Concessionnaire et véhicule">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-input name="dealer_name" label="Concessionnaire" required :value="old('dealer_name', $offer->options_json['dealer_name'] ?? '')" />
                <x-select name="model_code" label="Modèle" required>
                    @foreach ($gridModels as $m)
                        <option value="{{ $m->code }}" @selected(old('model_code', $offer->model_code) === $m->code)>{{ $m->code }} — {{ $m->brand }} {{ $m->model }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-card>

        <x-card title="Prix et livraison">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="price_ht" label="Prix HT (FCFA)" type="number" required min="1" step="0.01" :value="old('price_ht', $offer->price_ht)" />
                <x-input name="price_ttc" label="Prix TTC (FCFA)" type="number" min="0" step="0.01" :value="old('price_ttc', $offer->price_ttc)" />
                <x-input name="delivery_lead_weeks" label="Délai de livraison (semaines)" type="number" min="0" :value="old('delivery_lead_weeks', $offer->delivery_lead_weeks)" />
                <x-input name="warranty_duration_months" label="Garantie (mois)" type="number" min="0" :value="old('warranty_duration_months', $offer->warranty_duration_months)" />
                <x-input name="warranty_km" label="Garantie (km)" type="number" min="0" :value="old('warranty_km', $offer->warranty_km)" />
            </div>
        </x-card>

        <x-card title="Pièces jointes" description="Choisissez un fichier uniquement pour remplacer l'existant.">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <x-form-field label="Offre commerciale" for="offer_path" :help="$offer->offer_path ? 'Déjà fournie.' : null">
                    <input type="file" id="offer_path" name="offer_path" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="w-full text-[13px]">
                </x-form-field>
                <x-form-field label="Pro forma" for="pro_forma_path" :help="$offer->pro_forma_path ? 'Déjà fournie.' : null">
                    <input type="file" id="pro_forma_path" name="pro_forma_path" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="w-full text-[13px]">
                </x-form-field>
                <x-form-field label="Fiche technique" for="technical_sheet_path" :help="$offer->technical_sheet_path ? 'Déjà fournie.' : null">
                    <input type="file" id="technical_sheet_path" name="technical_sheet_path" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="w-full text-[13px]">
                </x-form-field>
            </div>
            <x-textarea name="comments" label="Commentaires" rows="2" :value="old('comments', $offer->comments)" class="mt-3" />
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f04.show', $sourcing)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
