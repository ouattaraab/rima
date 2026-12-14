@extends('layouts.app')

@section('title', 'Detail intervention - ' . $order->reference)
@section('header', 'Detail intervention')

@section('content')
<div class="space-y-5" x-data="{ showCancelModal: false, showPartForm: false, partName: '', partRef: '', partQty: 1, partPrice: 0 }">
    <div class="mb-4">
        <a href="{{ route('maintenance.index') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-500 hover:text-[#1B4F72] transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Retour aux interventions
        </a>
    </div>

    {{-- En-tete avec statut et actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <h2 class="text-lg font-bold text-slate-900">{{ $order->reference }}</h2>
            {!! $order->status_badge !!}
            {!! $order->priority_badge !!}
        </div>
        <div class="flex items-center gap-2">
            @if($order->isEditable())
                @can('maintenance.update')
                <a href="{{ route('maintenance.edit', $order->id) }}" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                    Modifier
                </a>
                @endcan
            @endif

            @if($order->isDraft() || $order->isPending())
                @can('maintenance.update')
                <form method="POST" action="{{ route('maintenance.start', $order->id) }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-blue-600 rounded-full hover:bg-blue-700 transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/></svg>
                        Demarrer
                    </button>
                </form>
                <button type="button" @@click="showCancelModal = true" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-red-600 rounded-full hover:bg-red-700 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    Annuler
                </button>
                @endcan
            @endif

            @if($order->isInProgress())
                @can('maintenance.update')
                <form method="POST" action="{{ route('maintenance.complete', $order->id) }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Terminer
                    </button>
                </form>
                <button type="button" @@click="showCancelModal = true" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-red-600 rounded-full hover:bg-red-700 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    Annuler
                </button>
                @endcan
            @endif
        </div>
    </div>

    {{-- Info annulation --}}
    @if($order->isCancelled())
    <div class="bg-red-50 border border-red-200 p-4">
        <div class="flex items-start gap-3">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            <div>
                <p class="text-[13px] font-semibold text-red-800">Intervention annulee</p>
                @if($order->internal_notes)
                    <p class="text-[12px] text-red-700 mt-1">{{ $order->internal_notes }}</p>
                @endif
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Detail principal --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Informations --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-4">Informations de l'intervention</h3>
                <div class="grid grid-cols-2 gap-y-3 gap-x-8 text-[13px]">
                    <div>
                        <span class="text-slate-500">Type</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->type_label }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Categorie</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->category_label }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Priorite</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->priority_label }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Kilometrage a l'entree</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->mileage_at_entry ? number_format($order->mileage_at_entry, 0, ',', ' ') . ' km' : '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date d'entree</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->entry_date?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Fin estimee</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->estimated_completion?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                    @if($order->actual_completion)
                    <div>
                        <span class="text-slate-500">Fin reelle</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->actual_completion->format('d/m/Y') }}</p>
                    </div>
                    @endif
                    <div>
                        <span class="text-slate-500">Duree</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $order->duration_days }} jour(s)</p>
                    </div>
                </div>

                {{-- Couts --}}
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-y-3 gap-x-8 text-[13px]">
                        <div>
                            <span class="text-slate-500">Cout main d'oeuvre</span>
                            <p class="font-medium text-slate-900 mt-0.5">{{ $order->labor_cost ? number_format($order->labor_cost, 0, ',', ' ') . ' F' : '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">Cout pieces</span>
                            <p class="font-medium text-slate-900 mt-0.5">{{ $order->parts_cost ? number_format($order->parts_cost, 0, ',', ' ') . ' F' : '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">Cout total</span>
                            <p class="font-bold text-[#1B4F72] mt-0.5">{{ $order->actual_cost ? number_format($order->actual_cost, 0, ',', ' ') . ' FCFA' : '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Description --}}
                @if($order->description)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <span class="text-[12px] text-slate-500">Description</span>
                    <p class="text-[13px] text-slate-700 mt-1">{{ $order->description }}</p>
                </div>
                @endif

                {{-- Diagnostic --}}
                @if($order->diagnosis)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <span class="text-[12px] text-slate-500">Diagnostic</span>
                    <p class="text-[13px] text-slate-700 mt-1">{{ $order->diagnosis }}</p>
                </div>
                @endif

                {{-- Notes --}}
                @if($order->notes)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <span class="text-[12px] text-slate-500">Notes</span>
                    <p class="text-[13px] text-slate-700 mt-1">{{ $order->notes }}</p>
                </div>
                @endif
            </div>

            {{-- Pieces --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-[14px] font-semibold text-slate-800">Pieces utilisees</h3>
                    @if($order->isEditable() || $order->isInProgress())
                        @can('maintenance.update')
                        <button type="button" @@click="showPartForm = !showPartForm" class="text-[12px] text-[#1B4F72] hover:underline">
                            + Ajouter une piece
                        </button>
                        @endcan
                    @endif
                </div>

                {{-- Formulaire ajout piece inline --}}
                <div x-show="showPartForm" x-cloak class="mb-4 p-4 bg-slate-50">
                    <form method="POST" action="{{ route('maintenance.parts.store', $order->id) }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <x-input name="name" label="Nom" required placeholder="Ex: Filtre a huile" x-model="partName" />
                            <x-input name="reference" label="Reference" placeholder="REF-001" x-model="partRef" />
                            <x-input type="number" name="quantity" label="Quantite" required min="1" step="0.01" x-model.number="partQty" />
                            <x-input type="number" name="unit_price" label="Prix unitaire (F)" required min="0" step="0.01" x-model.number="partPrice" />
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="px-4 py-1.5 text-[12px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">Ajouter</button>
                            <button type="button" @@click="showPartForm = false" class="px-4 py-1.5 text-[12px] text-slate-600 bg-slate-100 rounded-full hover:bg-slate-200">Fermer</button>
                            <span class="text-[11px] text-slate-500 ml-2">Total: <strong x-text="(partQty * partPrice).toLocaleString('fr-FR')"></strong> F</span>
                        </div>
                    </form>
                </div>

                @if($order->parts->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-[12px]">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Designation</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Reference</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Qte</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Prix unit.</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Total</th>
                                @if($order->isEditable() || $order->isInProgress())
                                <th class="px-3 py-2 text-right font-semibold text-slate-600"></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($order->parts as $part)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $part->name }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $part->reference ?? '-' }}</td>
                                <td class="px-3 py-2 text-right text-slate-700">{{ number_format($part->quantity, 0, ',', ' ') }}</td>
                                <td class="px-3 py-2 text-right text-slate-700">{{ number_format($part->unit_price, 0, ',', ' ') }} F</td>
                                <td class="px-3 py-2 text-right font-medium text-slate-900">{{ number_format($part->total_price, 0, ',', ' ') }} F</td>
                                @if($order->isEditable() || $order->isInProgress())
                                <td class="px-3 py-2 text-right">
                                    @can('maintenance.update')
                                    <form method="POST" action="{{ route('maintenance.parts.destroy', [$order->id, $part->id]) }}" class="inline" onsubmit="return confirm('Supprimer cette piece ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-[11px]">Retirer</button>
                                    </form>
                                    @endcan
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-[13px] text-slate-400">Aucune piece enregistree.</p>
                @endif
            </div>

            {{-- Photos --}}
            @if($order->attachments && count($order->attachments) > 0)
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Photos</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    @foreach($order->attachments as $photo)
                        <img src="{{ Storage::url($photo) }}" alt="Photo" class="w-full h-32 object-cover rounded">
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Historique vehicule --}}
            @if(isset($vehicleHistory) && $vehicleHistory->isNotEmpty())
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Dernieres interventions de ce vehicule</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-[12px]">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Ref</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Date</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Type</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Categorie</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Cout</th>
                                <th class="px-3 py-2 text-center font-semibold text-slate-600">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($vehicleHistory as $h)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-3 py-2 text-slate-700">
                                    <a href="{{ route('maintenance.show', $h->id) }}" class="text-[#1B4F72] hover:underline">{{ $h->reference }}</a>
                                </td>
                                <td class="px-3 py-2 text-slate-700">{{ $h->entry_date?->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $h->type_label }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $h->category_label }}</td>
                                <td class="px-3 py-2 text-right text-slate-700">{{ $h->actual_cost ? number_format($h->actual_cost, 0, ',', ' ') . ' F' : '-' }}</td>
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
            {{-- Vehicule --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Vehicule</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Immatriculation</span>
                        <p class="font-medium text-slate-900">{{ $order->vehicle->registration_number ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Marque / Modele</span>
                        <p class="font-medium text-slate-900">{{ $order->vehicle->brand ?? '' }} {{ $order->vehicle->model ?? '' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Type</span>
                        <p class="font-medium text-slate-900">{{ $order->vehicle->vehicle_type ?? '-' }}</p>
                    </div>
                    @if($order->vehicle->current_mileage ?? false)
                    <div>
                        <span class="text-slate-500">Kilometrage actuel</span>
                        <p class="font-medium text-slate-900">{{ number_format($order->vehicle->current_mileage, 0, ',', ' ') }} km</p>
                    </div>
                    @endif
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <a href="{{ route('vehicles.show', $order->vehicle_id) }}" class="text-[12px] text-[#1B4F72] hover:underline">Voir la fiche vehicule &rarr;</a>
                </div>
            </div>

            {{-- Garage --}}
            @if($order->garage)
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Garage</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Nom</span>
                        <p class="font-medium text-slate-900">{{ $order->garage->name }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Type</span>
                        <p class="font-medium text-slate-900">{{ $order->garage->type_label }}</p>
                    </div>
                    @if($order->garage->phone)
                    <div>
                        <span class="text-slate-500">Telephone</span>
                        <p class="font-medium text-slate-900">{{ $order->garage->phone }}</p>
                    </div>
                    @endif
                    @if($order->garage->address)
                    <div>
                        <span class="text-slate-500">Adresse</span>
                        <p class="font-medium text-slate-900">{{ $order->garage->address }}</p>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Metadata --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Metadata</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Cree par</span>
                        <p class="font-medium text-slate-900">{{ $order->creator->full_name ?? '-' }}</p>
                    </div>
                    @if($order->reporter)
                    <div>
                        <span class="text-slate-500">Signale par</span>
                        <p class="font-medium text-slate-900">{{ $order->reporter->full_name }}</p>
                    </div>
                    @endif
                    @if($order->assignee)
                    <div>
                        <span class="text-slate-500">Assigne a</span>
                        <p class="font-medium text-slate-900">{{ $order->assignee->full_name }}</p>
                    </div>
                    @endif
                    <div>
                        <span class="text-slate-500">Date de creation</span>
                        <p class="font-medium text-slate-900">{{ $order->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @if($order->validated_at)
                    <div>
                        <span class="text-slate-500">Valide par</span>
                        <p class="font-medium text-slate-900">{{ $order->validator->full_name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date validation</span>
                        <p class="font-medium text-slate-900">{{ $order->validated_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @endif
                    @if($order->completed_at)
                    <div>
                        <span class="text-slate-500">Termine par</span>
                        <p class="font-medium text-slate-900">{{ $order->completedBy->full_name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date completion</span>
                        <p class="font-medium text-slate-900">{{ $order->completed_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Timeline --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Chronologie</h3>
                <div class="space-y-3 text-[12px]">
                    <div class="flex items-start gap-2">
                        <div class="w-2 h-2 rounded-full bg-slate-400 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-slate-700 font-medium">Cree</p>
                            <p class="text-slate-500">{{ $order->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                    @if($order->validated_at)
                    <div class="flex items-start gap-2">
                        <div class="w-2 h-2 rounded-full bg-amber-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-slate-700 font-medium">Valide</p>
                            <p class="text-slate-500">{{ $order->validated_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                    @endif
                    @if($order->isInProgress() || $order->isCompleted())
                    <div class="flex items-start gap-2">
                        <div class="w-2 h-2 rounded-full bg-blue-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-slate-700 font-medium">En cours</p>
                        </div>
                    </div>
                    @endif
                    @if($order->completed_at)
                    <div class="flex items-start gap-2">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-slate-700 font-medium">Termine</p>
                            <p class="text-slate-500">{{ $order->completed_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>
                    @endif
                    @if($order->isCancelled())
                    <div class="flex items-start gap-2">
                        <div class="w-2 h-2 rounded-full bg-red-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-slate-700 font-medium">Annule</p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal annulation --}}
    <div x-show="showCancelModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @@keydown.escape.window="showCancelModal = false">
        <div class="bg-white  shadow-xl w-full max-w-md p-6" @@click.away="showCancelModal = false">
            <h3 class="text-[15px] font-bold text-slate-900 mb-4">Annuler cette intervention</h3>
            <form method="POST" action="{{ route('maintenance.cancel', $order->id) }}">
                @csrf
                <div class="space-y-3">
                    <x-textarea name="internal_notes" label="Motif d'annulation" rows="3" placeholder="Raison de l'annulation..." />
                </div>
                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" @@click="showCancelModal = false" class="px-4 py-2 text-[13px] text-slate-600 bg-slate-100 rounded-full hover:bg-slate-200">Fermer</button>
                    <button type="submit" class="px-4 py-2 text-[13px] font-medium text-white bg-red-600 rounded-full hover:bg-red-700">Confirmer l'annulation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
