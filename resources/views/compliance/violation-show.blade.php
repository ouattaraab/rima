@extends('layouts.app')

@section('title', 'Detail amende - ' . $violation->reference)
@section('header', 'Detail amende')

@section('content')
<div class="space-y-5" x-data="{ showPaymentModal: false }">
    <div class="mb-4">
        <a href="{{ route('compliance.violations') }}" class="inline-flex items-center gap-1.5 text-[13px] text-slate-500 hover:text-[#1B4F72] transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            Retour aux amendes
        </a>
    </div>

    {{-- En-tete avec statut et actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <h2 class="text-lg font-bold text-slate-900">{{ $violation->reference }}</h2>
            {!! $violation->status_badge !!}
            {!! $violation->payment_status_badge !!}
        </div>
        <div class="flex items-center gap-2">
            @if($violation->status === 'draft')
                @can('conformite.update')
                <a href="{{ route('compliance.violations.edit', $violation->id) }}" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-slate-600 bg-white rounded-full hover:bg-slate-50 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                    Modifier
                </a>
                @endcan
            @endif

            @if($violation->status === 'draft')
                @can('conformite.update')
                <form method="POST" action="{{ route('compliance.violations.update', $violation->id) }}" class="inline">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="confirmed">
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-blue-600 rounded-full hover:bg-blue-700 transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                        Confirmer
                    </button>
                </form>
                @endcan
            @endif

            @if($violation->payment_status !== 'paid')
                @can('conformite.update')
                <button type="button" @@click="showPaymentModal = true" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
                    Marquer comme paye
                </button>
                @endcan
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Detail principal (2/3) --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Informations --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-4">Informations de l'infraction</h3>
                <div class="grid grid-cols-2 gap-y-3 gap-x-8 text-[13px]">
                    <div>
                        <span class="text-slate-500">Type</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $violation->type_label }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $violation->violation_date?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Lieu</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ $violation->location ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Montant amende</span>
                        <p class="font-bold text-[#1B4F72] mt-0.5">{{ number_format($violation->fine_amount, 0, ',', ' ') }} FCFA</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Montant paye</span>
                        <p class="font-medium text-slate-900 mt-0.5">{{ number_format($violation->paid_amount ?? 0, 0, ',', ' ') }} FCFA</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Reste a payer</span>
                        <p class="font-medium {{ $violation->remainingAmount() > 0 ? 'text-red-600' : 'text-emerald-600' }} mt-0.5">{{ number_format($violation->remainingAmount(), 0, ',', ' ') }} FCFA</p>
                    </div>
                </div>

                {{-- Description --}}
                @if($violation->description)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <span class="text-[12px] text-slate-500">Description</span>
                    <p class="text-[13px] text-slate-700 mt-1">{{ $violation->description }}</p>
                </div>
                @endif
            </div>

            {{-- Photos --}}
            @if($violation->photos && count($violation->photos) > 0)
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Photos</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    @foreach($violation->photos as $photo)
                        <img src="{{ Storage::url($photo) }}" alt="Photo" class="w-full h-32 object-cover rounded">
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Historique infractions du vehicule --}}
            @if(isset($vehicleViolations) && $vehicleViolations->isNotEmpty())
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Historique infractions de ce vehicule</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-[12px]">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Ref</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Date</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Type</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Montant</th>
                                <th class="px-3 py-2 text-center font-semibold text-slate-600">Paiement</th>
                                <th class="px-3 py-2 text-center font-semibold text-slate-600">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($vehicleViolations as $v)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-3 py-2 text-slate-700">
                                    <a href="{{ route('compliance.violations.show', $v->id) }}" class="text-[#1B4F72] hover:underline">{{ $v->reference }}</a>
                                </td>
                                <td class="px-3 py-2 text-slate-700">{{ $v->violation_date?->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $v->type_label }}</td>
                                <td class="px-3 py-2 text-right text-slate-700">{{ number_format($v->fine_amount, 0, ',', ' ') }} F</td>
                                <td class="px-3 py-2 text-center">{!! $v->payment_status_badge !!}</td>
                                <td class="px-3 py-2 text-center">{!! $v->status_badge !!}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        {{-- Sidebar info (1/3) --}}
        <div class="space-y-5">
            {{-- Vehicule --}}
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Vehicule</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Immatriculation</span>
                        <p class="font-medium text-slate-900">{{ $violation->vehicle->registration_number ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Marque / Modele</span>
                        <p class="font-medium text-slate-900">{{ $violation->vehicle->brand ?? '' }} {{ $violation->vehicle->model ?? '' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Type</span>
                        <p class="font-medium text-slate-900">{{ $violation->vehicle->vehicle_type ?? '-' }}</p>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100">
                    <a href="{{ route('vehicles.show', $violation->vehicle_id) }}" class="text-[12px] text-[#1B4F72] hover:underline">Voir la fiche vehicule &rarr;</a>
                </div>
            </div>

            {{-- Conducteur --}}
            @if($violation->driver)
            <div class="border-t border-dashed border-slate-200 pt-5">
                <h3 class="text-[14px] font-semibold text-slate-800 mb-3">Conducteur</h3>
                <div class="space-y-2 text-[13px]">
                    <div>
                        <span class="text-slate-500">Nom</span>
                        <p class="font-medium text-slate-900">{{ $violation->driver->full_name }}</p>
                    </div>
                    @if($violation->driver->email)
                    <div>
                        <span class="text-slate-500">Email</span>
                        <p class="font-medium text-slate-900">{{ $violation->driver->email }}</p>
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
                        <p class="font-medium text-slate-900">{{ $violation->creator->full_name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-500">Date de creation</span>
                        <p class="font-medium text-slate-900">{{ $violation->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @if($violation->payment_date)
                    <div>
                        <span class="text-slate-500">Date de paiement</span>
                        <p class="font-medium text-slate-900">{{ $violation->payment_date->format('d/m/Y') }}</p>
                    </div>
                    @endif
                    @if($violation->payment_reference)
                    <div>
                        <span class="text-slate-500">Reference paiement</span>
                        <p class="font-medium text-slate-900">{{ $violation->payment_reference }}</p>
                    </div>
                    @endif
                    @if($violation->due_date)
                    <div>
                        <span class="text-slate-500">Date limite</span>
                        <p class="font-medium {{ $violation->isOverdue() ? 'text-red-600' : 'text-slate-900' }}">{{ $violation->due_date->format('d/m/Y') }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal paiement --}}
    <div x-show="showPaymentModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @@keydown.escape.window="showPaymentModal = false">
        <div class="bg-white  shadow-xl w-full max-w-md p-6" @@click.away="showPaymentModal = false">
            <h3 class="text-[15px] font-bold text-slate-900 mb-4">Enregistrer un paiement</h3>
            <form method="POST" action="{{ route('compliance.violations.update', $violation->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="payment_status" value="paid">
                <div class="space-y-3">
                    <x-input type="number" name="paid_amount" label="Montant paye (F)" required :value="$violation->fine_amount" min="0" step="0.01" />
                    <x-input type="date" name="payment_date" label="Date de paiement" required :value="now()->format('Y-m-d')" />
                    <x-input name="payment_reference" label="Reference de paiement" placeholder="Numero de recu, reference bancaire..." />
                </div>
                <div class="flex items-center justify-end gap-3 mt-5">
                    <button type="button" @@click="showPaymentModal = false" class="px-4 py-2 text-[13px] text-slate-600 bg-slate-100 rounded-full hover:bg-slate-200">Fermer</button>
                    <button type="submit" class="px-4 py-2 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64]">Confirmer le paiement</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
