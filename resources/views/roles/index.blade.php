@extends('layouts.app')

@section('title', 'Rôles et permissions')
@section('header', 'Rôles et permissions')

@section('content')
<x-page-header title="Rôles et permissions" :description="$roles->count() . ' rôle(s) configuré(s).'">
    <x-slot name="actions">
        <x-btn icon="plus-sign" :href="route('roles.create')">Nouveau rôle</x-btn>
    </x-slot>
</x-page-header>

@if($roles->isEmpty())
    <x-empty-state title="Aucun rôle configuré" icon="shield-user" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Rôle</th>
                <th class="num">Permissions</th>
                <th class="num">Utilisateurs</th>
                <th>Type</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($roles as $role)
                <tr>
                    <td class="font-semibold">{{ $role->name }}</td>
                    <td class="num">{{ $role->permissions_count }}</td>
                    <td class="num">{{ $role->users_count }}</td>
                    <td><x-badge :tone="$role->is_system ? 'warning' : 'neutral'">{{ $role->is_system ? 'Système' : 'Personnalisé' }}</x-badge></td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="edit-02" :href="route('roles.edit', $role->id)">Modifier</x-btn></td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
@endsection
