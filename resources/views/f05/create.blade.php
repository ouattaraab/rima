@extends('layouts.app')

@section('title', 'Nouvelle lettre de commande')
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl">
<div x-data="{ dealer: '{{ old('dealer_id') }}' }">
    <x-page-header title="Nouvelle lettre de commande" description="Une commande regroupe des sourcings validés d'un même concessionnaire." :back="route('f05.index')" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    @if ($validatedSourcings->isEmpty())
        <x-empty-state
            title="Aucun sourcing validé disponible"
            description="Validez un sourcing véhicules avant de créer une commande."
            icon="search-01"
            actionLabel="Aller aux sourcings"
            :actionHref="route('f04.index')" />
    @else
        <form method="POST" action="{{ route('f05.store') }}" class="space-y-4">
            @csrf

            <x-card title="Commande">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <x-select name="dealer_id" label="Concessionnaire" placeholder="— Choisir —" required x-model="dealer">
                        @foreach ($validatedSourcings as $dealerId => $sourcings)
                            <option value="{{ $dealerId }}">{{ $sourcings->first()->retainedOffer?->options_json['dealer_name'] ?? $dealerId }} ({{ $sourcings->count() }} sourcing{{ $sourcings->count() > 1 ? 's' : '' }})</option>
                        @endforeach
                    </x-select>
                    <x-select name="financing_mode" label="Mode de financement" required :options="['funds_own' => 'Fonds propres', 'credit_bail' => 'Crédit-bail']" />
                    <x-input name="expected_delivery_date" label="Date de livraison souhaitée" type="date" :min="now()->toDateString()" />
                </div>
                <x-textarea name="delivery_terms" label="Cadence de livraison" rows="2" placeholder="Ex : 10 véhicules au T1, 10 au T2…" class="mt-3" />
            </x-card>

            <h3 class="font-heading text-[15px] font-bold text-slate-900">Sourcings à intégrer</h3>

            @foreach ($validatedSourcings as $dealerId => $sourcings)
                <div x-show="dealer === '{{ $dealerId }}'" x-cloak>
                    <x-table>
                        <thead>
                            <tr>
                                <th class="w-10"><span class="sr-only">Sélection</span></th>
                                <th>Ligne programme</th>
                                <th>Modèle</th>
                                <th class="num">Prix (FCFA)</th>
                                <th class="num">Quantité</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sourcings as $sourcing)
                                <tr>
                                    <td><input type="checkbox" name="sourcing_ids[]" value="{{ $sourcing->id }}" aria-label="Sélectionner" class="accent-[#2DB56B]"
                                               @checked(in_array($sourcing->id, old('sourcing_ids', []))) :disabled="dealer !== '{{ $dealerId }}'" /></td>
                                    <td>{{ $sourcing->programLine?->equipment_code ?? '—' }}</td>
                                    <td class="font-mono">{{ $sourcing->proposed_model_code }}</td>
                                    <td class="num">{{ number_format((float) $sourcing->retained_price, 0, ',', ' ') }}</td>
                                    <td class="num">{{ $sourcing->programLine?->quantity ?? 1 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                </div>
            @endforeach
            <p x-show="!dealer" class="text-[13px] text-slate-500">Sélectionnez d'abord un concessionnaire.</p>

            <div class="flex items-center justify-end gap-2">
                <x-btn variant="outline" :href="route('f05.index')">Annuler</x-btn>
                <x-btn type="submit" icon="plus-sign">Créer la commande</x-btn>
            </div>
        </form>
    @endif
</div>
</div>
@endsection
