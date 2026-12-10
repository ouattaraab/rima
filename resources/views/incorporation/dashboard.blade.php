@extends('layouts.app')

@section('title', 'Vue d\'ensemble Incorporation')
@section('header', 'Vue d\'ensemble Incorporation')

@section('content')
<div>
    <x-page-header title="Vue d'ensemble Incorporation"
                   description="Pilotage global du flux d'incorporation des véhicules : programme, acquisition, mise en parc." />

    {{-- F16 : KPIs minimaux du flux d'incorporation (MVP1) --}}
    <x-incorporation-kpis :widgets="$widgets" />

    {{-- Section Synthese / raccourcis --}}
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-0 border-t border-dashed border-slate-200 mt-8">
        <div class="p-6 lg:border-r lg:border-dashed lg:border-slate-200">
            <h3 class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-3">Points d'attention</h3>
            <ul class="space-y-3 text-[13px] text-slate-700">
                <li class="flex items-start gap-2.5">
                    <x-icon name="task-01" class="text-[#2DB56B] mt-0.5" />
                    <span>
                        <strong class="text-slate-900">{{ number_format($widgets['receptions_a_faire'] ?? 0, 0, ',', ' ') }}</strong>
                        réceptions restent à enregistrer.
                    </span>
                </li>
                <li class="flex items-start gap-2.5">
                    <x-icon name="tag-01" class="text-[#2DB56B] mt-0.5" />
                    <span>
                        <strong class="text-slate-900">{{ number_format($widgets['immatriculations_en_attente'] ?? 0, 0, ',', ' ') }}</strong>
                        véhicules livrés attendent une immatriculation provisoire.
                    </span>
                </li>
                <li class="flex items-start gap-2.5">
                    <x-icon name="alert-02" class="{{ ($widgets['financements_alerte'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-300' }} mt-0.5" />
                    <span>
                        <strong class="{{ ($widgets['financements_alerte'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ number_format($widgets['financements_alerte'] ?? 0, 0, ',', ' ') }}</strong>
                        dossiers de crédit-bail arrivent à échéance de tirage sous 30 jours.
                    </span>
                </li>
            </ul>
        </div>

        <div class="p-6 lg:border-r lg:border-dashed lg:border-slate-200">
            <h3 class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-3">Volumes en cours</h3>
            <dl class="space-y-2.5 text-[13px]">
                <div class="flex items-baseline justify-between">
                    <dt class="text-slate-500">Programmes publiés</dt>
                    <dd class="font-semibold text-slate-900">{{ number_format($widgets['programmes_actifs'] ?? 0, 0, ',', ' ') }}</dd>
                </div>
                <div class="flex items-baseline justify-between">
                    <dt class="text-slate-500">Lignes en préparation</dt>
                    <dd class="font-semibold text-slate-900">{{ number_format($widgets['lignes_en_preparation'] ?? 0, 0, ',', ' ') }}</dd>
                </div>
                <div class="flex items-baseline justify-between">
                    <dt class="text-slate-500">Commandes en cours</dt>
                    <dd class="font-semibold text-slate-900">{{ number_format($widgets['commandes_en_cours'] ?? 0, 0, ',', ' ') }}</dd>
                </div>
                <div class="flex items-baseline justify-between">
                    <dt class="text-slate-500">Hors budget ouverts</dt>
                    <dd class="font-semibold text-slate-900">{{ number_format($widgets['hors_budget_ouverts'] ?? 0, 0, ',', ' ') }}</dd>
                </div>
            </dl>
        </div>

        <div class="p-6">
            <h3 class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-3">Raccourcis</h3>
            <div class="flex flex-col gap-2.5">
                @can('program.view')
                    <a href="{{ route('f01.index') }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#2DB56B] transition-colors">
                        <x-icon name="invoice-03" class="text-slate-400" /> Programme budgétaire
                    </a>
                @endcan
                @can('out_of_budget.view')
                    <a href="{{ route('f03.index') }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#2DB56B] transition-colors">
                        <x-icon name="flag-01" class="text-slate-400" /> Besoins hors budget
                    </a>
                @endcan
                @can('order.view')
                    <a href="{{ route('f05.index') }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#2DB56B] transition-colors">
                        <x-icon name="invoice-01" class="text-slate-400" /> Lettres de commande
                    </a>
                @endcan
                @can('financing.view')
                    <a href="{{ route('f06.index') }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#2DB56B] transition-colors">
                        <x-icon name="wallet-01" class="text-slate-400" /> Financements
                    </a>
                @endcan
                @can('delivery.view')
                    <a href="{{ route('f07.index') }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#2DB56B] transition-colors">
                        <x-icon name="task-01" class="text-slate-400" /> Réceptions
                    </a>
                @endcan
                @can('registration.view')
                    <a href="{{ route('f08.index') }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#2DB56B] transition-colors">
                        <x-icon name="tag-01" class="text-slate-400" /> Immatriculations
                    </a>
                @endcan
            </div>
        </div>
    </section>
</div>
@endsection
