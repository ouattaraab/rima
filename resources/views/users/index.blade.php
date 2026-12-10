@extends('layouts.app')

@section('title', 'Utilisateurs')
@section('header', 'Utilisateurs')

@section('content')
@php
    $roleLibelles = [
        'agent_cidec' => 'Agent CIDEC',
        'supervisor_cidec' => 'Superviseur CIDEC',
        'supervisor_sodeci' => 'Superviseur SODECI',
        'admin_sodeci' => 'Admin SODECI',
        'finance_dbcg' => 'Finance DBCG',
        'finance_dfc' => 'Finance DFC',
        'validateur_sodeci' => 'Validateur SODECI',
    ];
@endphp

<x-page-header title="Utilisateurs" description="Gestion des comptes utilisateurs.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('users.export', request()->only(['search', 'role', 'organization']))">Exporter Excel</x-btn>
        <x-btn icon="user-add-01" :href="route('users.create')">Nouvel utilisateur</x-btn>
    </x-slot>
</x-page-header>

<x-filters :action="route('users.index')" search="search" searchPlaceholder="Nom, identifiant ou e-mail…" :keys="['role', 'organization']">
    <select name="role" aria-label="Rôle">
        <option value="">Rôle : tous</option>
        @foreach($roleLibelles as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected(request('role') === $valeur)>{{ $libelle }}</option>
        @endforeach
    </select>
    <select name="organization" aria-label="Organisation">
        <option value="">Organisation : toutes</option>
        <option value="CIDEC" @selected(request('organization') === 'CIDEC')>CIDEC</option>
        <option value="SODECI" @selected(request('organization') === 'SODECI')>SODECI</option>
    </select>
</x-filters>

@if($users->isEmpty())
    <x-empty-state title="Aucun utilisateur trouvé" description="Modifiez vos filtres ou ajoutez un utilisateur." icon="user-group" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Utilisateur</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th>Organisation</th>
                <th>Région</th>
                <th>Statut</th>
                <th>Dernière connexion</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full bg-[#2DB56B] text-white text-[11px] font-bold flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($user->first_name, 0, 1) . mb_substr($user->last_name, 0, 1)) }}</span>
                            <div>
                                <p class="font-semibold text-slate-900">{{ $user->full_name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $user->username }}</p>
                            </div>
                        </div>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $roleLibelles[$user->role] ?? ($user->role ? ucfirst(str_replace('_', ' ', $user->role)) : '—') }}</td>
                    <td>{{ $user->organization }}</td>
                    <td>{{ $user->region ?? '—' }}</td>
                    <td>
                        @if($user->isLocked())
                            <x-badge tone="danger">Verrouillé</x-badge>
                        @elseif($user->is_active)
                            <x-badge tone="success">Actif</x-badge>
                        @else
                            <x-badge tone="neutral">Inactif</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ $user->last_login_at ? $user->last_login_at->format('d/m/Y H:i') : '—' }}</td>
                    <td class="actions">
                        <div class="inline-flex items-center gap-2">
                            @if($user->isLocked())
                                <form action="{{ route('users.unlock', $user->id) }}" method="POST">
                                    @csrf
                                    <x-btn type="submit" size="sm" variant="danger-outline" icon="lock-key">Débloquer</x-btn>
                                </form>
                            @endif
                            <x-btn size="sm" variant="outline" icon="edit-02" :href="route('users.edit', $user->id)">Modifier</x-btn>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
        @if($users->hasPages())
            <x-slot name="footer">{{ $users->withQueryString()->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
