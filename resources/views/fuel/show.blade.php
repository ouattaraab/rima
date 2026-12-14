@extends('layouts.app')

@section('title', 'Detail plein - ' . ($record->vehicle->registration_number ?? ''))
@section('header', 'Detail enregistrement carburant')

@section('content')
<div class="space-y-5" x-data="{ showRejectModal: false }">
    <div class="mb-4">
        <a href="{{ route('fuel.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-500 hover:text-[#1B4F72] transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Retour aux enregistrements
        </a>
    </div>

    {{-- En-tete avec statut et actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <h2 class="text-lg font-bold text-slate-900">{{ $record->vehicle->registration_number ?? '-' }}</h2>
            {!! $record->status_badge !!}
        </div>
        <div class="flex items-center gap-2">
            @if($record->isEditable())
                @can('carburant.update')
                <a href="{{ route('fuel.edit', $record->id) }}" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                    Modifier
                </a>
                @endcan
            @endif

            @if($record->isDraft())
                @can('carburant.validate')
                <form method="POST" action="{{ route('fuel.validate', $record->id) }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-emerald-600 rounded-full hover:bg-emerald-700 transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Valider
                    </button>
                </form>
                <button type="button" @@click="showRejectModal = true" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-red-600 rounded-full hover:bg-red-700 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    Rejeter
                </button>
                @endcan
            @endif
        </div>
    </div>

    {{-- Info rejet --}}
    @if($record->isRejected())
    <div class="bg-red-50 border border-red-200 p-4">
        <div class="flex items-start gap-3">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            <div>
                <p class="text-[13px] font-semibold text-red-800">Rejet : {{ $record->rejection_reason }}</p>
                @if($record->rejection_comment)
                    <p class="text-[12px] text-red-700 mt-1">{{ $record->rejection_comment }}</p>
                @endif
                <p class="text-[11px] text-red-500 mt-1">Par {{ $record->validator->full_name ?? '-' }} le {{ $record->validated_at?->format('d/m/Y H:i') }}</p>
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Detail principal --}}
        <div class="lg:col-span-2 space-y-5">
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-4">Informations du plein</h3>
                <div class="grid grid-cols-2 gap-y-3 gap-x-8 text-[13px]">
                    <div>
                        <span class="text-slate-500">Date</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->fill_date->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Type carburant</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->fuelType->name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Source</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->source_label }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Station</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->station_name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Quantite</span>
                        <p class="font-semibold text-slate-900 mt-0.5">{{ number_format($record->quantity_liters, 2, ',', ' ') }} L</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Prix unitaire</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ number_format($record->unit_price, 0, ',', ' ') }} FCFA</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Montant total</span>
                        <p class="font-bold text-[#1B4F72] mt-0.5">{{ number_format($record->total_cost, 0, ',', ' ') }} FCFA</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Kilometrage</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->mileage_at_fill ? number_format($record->mileage_at_fill, 0, ',', ' ') . ' km' : '-' }}</p>
                    </div>
                    @if($record->consumption_rate)
                    <div>
                        <span class="text-slate-500">Consommation</span>
                        <p class="font-semibold text-emerald-600 mt-0.5">{{ $record->consumption_rate }} L/100km</p>
                    </div>
                    @endif
                    @if($record->card_number)
                    <div>
                        <span class="text-slate-500">N. carte</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->card_number }}</p>
                    </div>
                    @endif
                    @if($record->bon_number)
                    <div>
                        <span class="text-slate-500">N. bon</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $record->bon_number }}</p>
                    </div>
                    @endif
                </div>

                @if($record->notes)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <span class="text-[12px] text-slate-500">Notes</span>
                    <p class="text-[13px] text-slate-700 mt-1">{{ $record->notes }}</p>
                </div>
                @endif
            </div>

            {{-- Photo recu --}}
            @if($record->receipt_photo)
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Photo du recu</h3>
                <img src="{{ Storage::url($record->receipt_photo) }}" alt="Recu" class="max-w-sm rounded">
            </div>
            @endif

            {{-- Historique vehicule --}}
            @if($vehicleHistory->isNotEmpty())
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Derniers pleins de ce vehicule</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-[12px]">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Date</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Source</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Litres</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Montant</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">km</th>
                                <th class="px-3 py-2 text-center font-semibold text-slate-600">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($vehicleHistory as $h)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-3 py-2 text-slate-700">{{ $h->fill_date->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $h->source_label }}</td>
                                <td class="px-3 py-2 text-right text-slate-700">{{ number_format($h->quantity_liters, 1, ',', ' ') }}</td>
                                <td class="px-3 py-2 text-right text-slate-700">{{ number_format($h->total_cost, 0, ',', ' ') }}</td>
                                <td class="px-3 py-2 text-right text-slate-500">{{ $h->mileage_at_fill ? number_format($h->mileage_at_fill, 0, ',', ' ') : '-' }}</td>
                                <td class="px-3 py-2 text-center">{!! $h->status_badge !!}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        {{-- Sidebar info --}}
        <div class="space-y-5">
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Vehicule</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Immatriculation</span>
                        <p class="font-medium text-slate-900">{{ $record->vehicle->registration_number ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Marque / Modele</span>
                        <p class="font-medium text-slate-900">{{ $record->vehicle->brand ?? '' }} {{ $record->vehicle->model ?? '' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Type</span>
                        <p class="font-medium text-slate-900">{{ $record->vehicle->vehicle_type ?? '-' }}</p>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <a href="{{ route('vehicles.show', $record->vehicle_id) }}" class="text-[12px] text-[#1B4F72] hover:underline">Voir la fiche vehicule &rarr;</a>
                </div>
            </div>

            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Metadata</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Saisi par</span>
                        <p class="font-medium text-slate-900">{{ $record->creator->full_name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date de saisie</span>
                        <p class="font-medium text-slate-900">{{ $record->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @if($record->isValidated())
                    <div>
                        <span class="text-slate-500">Valide par</span>
                        <p class="font-medium text-slate-900">{{ $record->validator->full_name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date validation</span>
                        <p class="font-medium text-slate-900">{{ $record->validated_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    @endif
                    @if($record->import)
                    <div>
                        <span class="text-slate-500">Import</span>
                        <p class="font-medium text-slate-900">{{ $record->import->filename }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal rejet --}}
    <div x-show="showRejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @@keydown.escape.window="showRejectModal = false">
        <div class="bg-white  shadow-xl w-full max-w-md p-6" @@click.away="showRejectModal = false">
            <h3 class="text-[15px] font-bold text-slate-900 mb-4">Rejeter cet enregistrement</h3>
            <form method="POST" action="{{ route('fuel.reject', $record->id) }}">
                @csrf
                <div class="space-y-3">
                    <x-select name="rejection_reason" label="Motif du rejet" required placeholder="— Selectionner —">
                        <option value="Donnees incorrectes">Donnees incorrectes</option>
                        <option value="Doublon">Doublon</option>
                        <option value="Montant incoherent">Montant incoherent</option>
                        <option value="Vehicule incorrect">Vehicule incorrect</option>
                        <option value="Autre">Autre</option>
                    </x-select>
                    <x-textarea name="rejection_comment" label="Commentaire" rows="3" placeholder="Details supplementaires..." />
                </div>
                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" @@click="showRejectModal = false" class="px-4 py-2 text-[13px] text-slate-600 bg-slate-100 rounded-full hover:bg-slate-200">Annuler</button>
                    <button type="submit" class="px-4 py-2 text-[13px] font-medium text-white bg-red-600 rounded-full hover:bg-red-700">Rejeter</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
