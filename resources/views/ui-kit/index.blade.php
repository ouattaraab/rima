@extends('layouts.app')

@section('title', 'UI Kit')

@section('breadcrumb')
<x-breadcrumb :items="[['label' => 'Design System'], ['label' => 'UI Kit PRIMA']]" />
@endsection

@section('content')
<div class="space-y-8 max-w-7xl">

    <x-page-header title="UI Kit PRIMA"
                   description="Composants réutilisables de la plateforme — inputs, filtres, cards, tables, alerts, badges." />


    {{-- STATISTIQUES, MODALE, CONFIRMATION --}}
    <x-stat-grid :cols="4">
        <x-kpi label="Programmes actifs" value="3" icon="file-01" hint="Budgets publiés" />
        <x-kpi label="Réceptions à faire" value="12" icon="inbox" hint="Commandes en attente" />
        <x-kpi label="Hors budget ouverts" value="2" icon="alert-02" tone="warning" hint="Demandes en circuit" />
        <x-kpi label="Financements en alerte" value="1" icon="clock-01" tone="danger" hint="Crédit-bail sous 30 jours" />
    </x-stat-grid>

    <x-card title="Modales et confirmations" description="Une seule façon de faire dans toute l'application" icon="information-circle">
        <div class="flex flex-wrap gap-2">
            <x-btn variant="secondary" data-modal-open="demo-modal" icon="plus-sign">Ouvrir une modale</x-btn>
            <form data-confirm="La ligne sera retirée du programme. Cette action est irréversible." data-confirm-title="Supprimer la ligne ?" data-confirm-label="Supprimer" data-confirm-danger
                  action="{{ url('ui-kit') }}" method="get">
                <x-btn type="submit" variant="danger-outline" icon="delete-02">Supprimer avec confirmation</x-btn>
            </form>
        </div>
    </x-card>

    <x-modal id="demo-modal" title="Ajouter une banque" subtitle="Elle sera proposée dans le choix du financement." icon="plus-sign">
        <x-input name="demo_banque" label="Nom de la banque" placeholder="ex: NSIA Banque" required />
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn data-modal-close>Enregistrer</x-btn>
        </x-slot>
    </x-modal>

    {{-- ============================================
         ALERTS
         ============================================ --}}
    <x-card title="Alerts" description="4 variantes : info / success / warning / danger" icon="alert-circle">
        <div class="space-y-3">
            <x-alert type="info" title="Information">Cette donnée est en cours de synchronisation avec la DFC.</x-alert>
            <x-alert type="success" title="Succès">Le référentiel a été publié avec succès.</x-alert>
            <x-alert type="warning" title="Attention" dismissible>Certains véhicules n'ont pas été rapprochés.</x-alert>
            <x-alert type="danger" title="Erreur">Impossible de générer la lettre de commande.</x-alert>
        </div>
    </x-card>

    {{-- ============================================
         BUTTONS
         ============================================ --}}
    <x-card title="Boutons" description="5 variants × 3 tailles" icon="plus-sign">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <x-btn variant="primary">Primaire</x-btn>
                <x-btn variant="secondary">Secondaire</x-btn>
                <x-btn variant="ghost">Ghost</x-btn>
                <x-btn variant="danger">Danger</x-btn>
                <x-btn variant="danger-outline">Danger outline</x-btn>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-btn variant="primary" size="sm" icon="plus-sign">Ajouter</x-btn>
                <x-btn variant="primary" icon="download-02">Exporter</x-btn>
                <x-btn variant="primary" size="lg" icon="checkmark-circle-02">Valider</x-btn>
            </div>
        </div>
    </x-card>

    {{-- ============================================
         FORM INPUTS
         ============================================ --}}
    <x-card title="Inputs & Selects" description="Champs de formulaire standards" icon="edit-02">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <x-input name="demo_text" label="Nom du véhicule" placeholder="ex: Toyota Hilux" required />
            <x-input name="demo_email" type="email" label="Email" placeholder="user@sodeci.ci" />
            <x-input name="demo_number" type="number" label="Montant (FCFA)" placeholder="0" />
            <x-input name="demo_date" type="date" label="Date d'immatriculation" />
            <x-select name="demo_select" label="Structure" placeholder="-- Choisir --" :options="['DBCG' => 'DBCG - Direction Budget', 'DFC' => 'DFC - Direction Financière', 'DPT' => 'DPT - Direction Patrimoine']" />
            <x-textarea name="demo_textarea" label="Commentaire" placeholder="Décrivez le véhicule..." rows="3" />
            <x-checkbox name="demo_check" label="Je confirme l'exactitude des données saisies" />
        </div>
    </x-card>

    {{-- ============================================
         SEARCH + FILTER BAR
         ============================================ --}}
    <x-card title="Search & Filtres" description="Champ recherche standalone + barre de filtres" icon="search-01">
        <div class="space-y-4">
            <div class="max-w-md">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">x-search</p>
                <x-search name="q_demo" placeholder="Rechercher un véhicule par immatriculation, VIN..." />
            </div>

            <div>
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">x-filter-bar + x-date-range</p>
                <x-filter-bar action="#">
                    <x-select name="structure" label="Structure" placeholder="Toutes" :options="['DBCG' => 'DBCG', 'DFC' => 'DFC']" />
                    <x-select name="status" label="Statut" placeholder="Tous" :options="['active' => 'Actif', 'draft' => 'Brouillon']" />
                    <x-date-range fromName="date_from" toName="date_to" label="Période" class="sm:col-span-2" />
                    <x-slot name="actions">
                        <x-btn type="submit" icon="filter">Filtrer</x-btn>
                        <x-btn variant="ghost" href="#">Réinitialiser</x-btn>
                    </x-slot>
                </x-filter-bar>
            </div>
        </div>
    </x-card>

    {{-- ============================================
         BADGES
         ============================================ --}}
    <x-card title="Badges" description="Étiquettes de statut colorées" icon="tag-01">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge tone="brand">Actif</x-badge>
            <x-badge tone="success">Validé</x-badge>
            <x-badge tone="warning">En attente</x-badge>
            <x-badge tone="danger">Rejeté</x-badge>
            <x-badge tone="info">Brouillon</x-badge>
            <x-badge tone="neutral">Système</x-badge>
        </div>
    </x-card>

    {{-- ============================================
         KPIs
         ============================================ --}}
    <x-card title="KPIs" description="Chiffres clés avec tendance" icon="chart-line-data-01">
        <div class="grid grid-cols-2 md:grid-cols-4">
            <x-kpi label="Véhicules totaux" value="1 247" tone="default" hint="+12 ce mois" />
            <x-kpi label="Validés" value="982" tone="success" hint="78% du parc" />
            <x-kpi label="En attente" value="214" tone="warning" hint="à traiter" />
            <x-kpi label="Rejetés" value="51" tone="danger" hint="à corriger" />
        </div>
    </x-card>

    {{-- ============================================
         TABLE
         ============================================ --}}
    <x-card title="Table" description="Tableau standard avec header, lignes, pagination" icon="dashboard-square-01" padding="none">
        <x-table class="!border-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Libellé</th>
                    <th>Famille</th>
                    <th>Statut</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-mono font-semibold text-slate-900">ORG-001</td>
                    <td>Direction Générale</td>
                    <td><x-badge tone="info">Organisation</x-badge></td>
                    <td><x-badge tone="success">Actif</x-badge></td>
                    <td class="text-right"><a href="#" class="text-[12px] text-[#2DB56B] hover:underline font-semibold">Voir</a></td>
                </tr>
                <tr>
                    <td class="font-mono font-semibold text-slate-900">ORG-002</td>
                    <td>Direction Budget Contrôle Gestion</td>
                    <td><x-badge tone="info">Organisation</x-badge></td>
                    <td><x-badge tone="success">Actif</x-badge></td>
                    <td class="text-right"><a href="#" class="text-[12px] text-[#2DB56B] hover:underline font-semibold">Voir</a></td>
                </tr>
                <tr>
                    <td class="font-mono font-semibold text-slate-900">VEH-003</td>
                    <td>Toyota Hilux 4x4</td>
                    <td><x-badge tone="brand">Véhicule</x-badge></td>
                    <td><x-badge tone="warning">Brouillon</x-badge></td>
                    <td class="text-right"><a href="#" class="text-[12px] text-[#2DB56B] hover:underline font-semibold">Voir</a></td>
                </tr>
            </tbody>
            <x-slot name="footer">
                <span class="text-[11.5px] text-slate-500">3 résultats affichés sur 247</span>
                <div class="flex items-center gap-1">
                    <button class="px-2.5 py-1 text-[12px] text-slate-500 hover:bg-slate-50">←</button>
                    <button class="rounded-full px-2.5 py-1 border border-[#2DB56B] bg-[#2DB56B] text-[12px] text-white font-semibold">1</button>
                    <button class="px-2.5 py-1 text-[12px] text-slate-500 hover:bg-slate-50">2</button>
                    <button class="px-2.5 py-1 text-[12px] text-slate-500 hover:bg-slate-50">→</button>
                </div>
            </x-slot>
        </x-table>
    </x-card>

    {{-- ============================================
         EMPTY STATE
         ============================================ --}}
    <x-card title="Empty State" description="État vide pour listes et tables" icon="inbox" padding="none">
        <x-empty-state title="Aucun véhicule trouvé"
                       description="Modifiez vos filtres ou créez un nouveau véhicule pour commencer."
                       icon="truck" />
    </x-card>

</div>
@endsection
