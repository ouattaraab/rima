@extends('layouts.app')

@section('title', 'Journal d\'audit')
@section('header', 'Journal d\'audit')

@section('content')
<div class="mx-auto max-w-5xl">
@php
    // Action technique → libellé et couleur
    $actionsLibelles = [
        'login' => ['Connexion', 'info'],
        'logout' => ['Déconnexion', 'info'],
        'create' => ['Création', 'success'],
        'update' => ['Modification', 'warning'],
        'update_financial' => ['Modification financière', 'warning'],
        'delete' => ['Suppression', 'danger'],
        'validate_vehicle' => ['Validation véhicule', 'success'],
        'reject_vehicle' => ['Rejet véhicule', 'danger'],
    ];
    // Noms de classes → noms métier
    $entites = [
        'auth' => 'Connexion', 'vehicle' => 'Véhicule', 'user' => 'Utilisateur',
        'Vehicle' => 'Véhicule', 'User' => 'Utilisateur', 'Program' => 'Programme budgétaire', 'ProgramLine' => 'Ligne de programme',
        'OutOfBudgetRequest' => 'Demande hors budget', 'Sourcing' => 'Sourcing', 'SourcingOffer' => 'Offre', 'Order' => 'Lettre de commande',
        'OrderLine' => 'Ligne de commande', 'Financing' => 'Financement', 'Delivery' => 'Réception', 'DeliveryReserve' => 'Réserve',
        'Registration' => 'Immatriculation', 'Grid' => 'Grille des modèles', 'GridModel' => 'Modèle de la grille',
        'Referential' => 'Référentiel', 'ReferentialValue' => 'Valeur de référentiel',
    ];
    $libelleEntite = fn ($e) => $entites[class_basename((string) $e)] ?? class_basename((string) $e);
    $verbes = ['created' => ['Création', 'success'], 'updated' => ['Modification', 'warning'], 'deleted' => ['Suppression', 'danger']];
    $libelleAction = function ($a) use ($actionsLibelles, $verbes, $libelleEntite, $entites) {
        if (isset($actionsLibelles[$a])) return $actionsLibelles[$a];
        [$verbe, $objet] = array_pad(explode('.', (string) $a, 2), 2, null);
        if (isset($verbes[$verbe])) {
            // « created.gridmodel » : on retrouve le nom sans tenir compte de la casse.
            $nom = collect($entites)->first(fn ($v, $k) => strcasecmp($k, (string) $objet) === 0);
            return [$verbes[$verbe][0] . ($nom ? ' · ' . $nom : ''), $verbes[$verbe][1]];
        }
        return [ucfirst(str_replace(['_', '.'], ' ', (string) $a)), 'neutral'];
    };
@endphp

<x-page-header title="Journal d'audit" description="Historique de toutes les actions effectuées dans le système.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02"
               :href="route('audit.export', request()->only(['action', 'entity_type', 'user_id', 'date_from', 'date_to', 'source']))">
            Exporter Excel
        </x-btn>
    </x-slot>
</x-page-header>

<x-filters :action="route('audit.index')" :keys="['action', 'entity_type', 'date_from', 'date_to']" :moreKeys="['source']">
    <select name="action" aria-label="Action">
        <option value="">Action : toutes</option>
        @foreach($actions as $action)
            <option value="{{ $action }}" @selected(request('action') === $action)>{{ $libelleAction($action)[0] }}</option>
        @endforeach
    </select>
    <select name="entity_type" aria-label="Entité">
        <option value="">Entité : toutes</option>
        @foreach($entityTypes as $type)
            <option value="{{ $type }}" @selected(request('entity_type') === $type)>{{ $libelleEntite($type) }}</option>
        @endforeach
    </select>
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Du
        <input type="date" name="date_from" value="{{ request('date_from') }}">
    </label>
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Au
        <input type="date" name="date_to" value="{{ request('date_to') }}">
    </label>
    <x-slot name="more">
        <select name="source" aria-label="Source">
            <option value="">Source : toutes</option>
            <option value="web" @selected(request('source') === 'web')>Web</option>
            <option value="api" @selected(request('source') === 'api')>Mobile (API)</option>
        </select>
    </x-slot>
</x-filters>

@if($logs->isEmpty())
    <x-empty-state title="Aucune entrée trouvée" description="Modifiez vos filtres pour voir d'autres résultats." icon="justice-scale-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Source</th>
                <th>Utilisateur</th>
                <th>Action</th>
                <th>Entité</th>
                <th class="actions">Détails</th>
            </tr>
        </thead>
        <tbody x-data="{ ouvert: null }">
            @foreach($logs as $log)
                @php [$libelle, $ton] = $libelleAction($log->action); @endphp
                <tr>
                    <td class="whitespace-nowrap">
                        <div class="text-slate-900">{{ $log->created_at->format('d/m/Y') }}</div>
                        <div class="text-[11px] text-slate-500">{{ $log->created_at->format('H:i:s') }}</div>
                    </td>
                    <td>
                        @if($log->source === 'api')
                            <x-badge tone="info"><x-icon name="smart-phone-01" size="sm" />Mobile</x-badge>
                        @elseif($log->source === 'web')
                            <x-badge tone="neutral"><x-icon name="computer" size="sm" />Web</x-badge>
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        <div class="font-semibold text-slate-900">{{ $log->user->full_name ?? '—' }}</div>
                        <div class="text-[11px] text-slate-500">{{ $log->user->role_label ?? '' }}</div>
                        <div class="text-[11px] text-slate-400 font-mono">{{ $log->ip_address }}</div>
                    </td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>
                        <span class="font-semibold text-slate-900">{{ $libelleEntite($log->entity_type) }}</span>
                        <span class="text-[11px] text-slate-500 block font-mono truncate max-w-[140px]" title="{{ $log->entity_id }}">{{ $log->entity_id }}</span>
                    </td>
                    <td class="actions">
                        @if($log->request_body)
                            <x-btn size="sm" variant="outline" icon="view" data-ligne="{{ $loop->index }}"
                                   @click="ouvert = ouvert === $el.dataset.ligne ? null : $el.dataset.ligne">
                                <span x-text="ouvert === '{{ $loop->index }}' ? 'Masquer' : 'Voir'">Voir</span>
                            </x-btn>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                @if($log->request_body)
                    <tr x-show="ouvert === '{{ $loop->index }}'" x-cloak>
                        <td colspan="6">
                            <p class="text-micro font-semibold text-slate-500 mb-1.5">Données envoyées</p>
                            <div class="rounded-md bg-white p-3 overflow-x-auto">
                                <pre class="text-[12px] text-slate-600 whitespace-pre-wrap break-words font-mono">{{ json_encode($log->request_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
        @if($logs->hasPages())
            <x-slot name="footer">{{ $logs->withQueryString()->links() }}</x-slot>
        @endif
    </x-table>
@endif
</div>
@endsection
