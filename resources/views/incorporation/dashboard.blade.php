@extends('layouts.app')

@section('title', 'Vue d\'ensemble Incorporation')
@section('header', 'Vue d\'ensemble Incorporation')

@section('content')
<div class="space-y-4">
    <x-page-header title="Vue d'ensemble Incorporation"
                   description="Pilotage global du flux d'incorporation des véhicules : programme, acquisition, mise en parc." />

    <x-incorporation-kpis :widgets="$widgets" />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <x-card title="Points d'attention">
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
        </x-card>

        <x-card title="Volumes en cours">
            <dl class="prima-dl">
                <div><dt>Programmes publiés</dt><dd>{{ number_format($widgets['programmes_actifs'] ?? 0, 0, ',', ' ') }}</dd></div>
                <div><dt>Lignes en préparation</dt><dd>{{ number_format($widgets['lignes_en_preparation'] ?? 0, 0, ',', ' ') }}</dd></div>
                <div><dt>Commandes en cours</dt><dd>{{ number_format($widgets['commandes_en_cours'] ?? 0, 0, ',', ' ') }}</dd></div>
                <div><dt>Hors budget ouverts</dt><dd>{{ number_format($widgets['hors_budget_ouverts'] ?? 0, 0, ',', ' ') }}</dd></div>
            </dl>
        </x-card>

        <x-card title="Raccourcis">
            <div class="flex flex-col items-start gap-2.5">
                @foreach([
                    ['program.view', 'f01.index', 'invoice-03', 'Programme budgétaire'],
                    ['out_of_budget.view', 'f03.index', 'flag-01', 'Besoins hors budget'],
                    ['order.view', 'f05.index', 'invoice-01', 'Lettres de commande'],
                    ['financing.view', 'f06.index', 'wallet-01', 'Financements'],
                    ['delivery.view', 'f07.index', 'task-01', 'Réceptions'],
                    ['registration.view', 'f08.index', 'tag-01', 'Immatriculations'],
                ] as [$ability, $route, $icon, $label])
                    @can($ability)
                        <a href="{{ route($route) }}" class="inline-flex items-center gap-2 text-[13px] text-slate-700 hover:text-[#009845] transition-colors">
                            <x-icon :name="$icon" class="text-slate-400" /> {{ $label }}
                        </a>
                    @endcan
                @endforeach
            </div>
        </x-card>
    </div>
</div>
@endsection
