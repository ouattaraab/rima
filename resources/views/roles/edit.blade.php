@extends('layouts.app')

@section('title', 'Modifier le rôle')
@section('header', 'Modifier le rôle')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Modifier le rôle" :back="route('roles.index')" />

    <form action="{{ route('roles.update', $role->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <x-card title="Identité du rôle" :description="$isSystem ? 'Ce rôle système ne peut pas être renommé. Vous pouvez modifier ses permissions.' : 'Nom unique identifiant ce rôle dans le système.'">
            @if($isSystem)
                <div>
                    <label for="role-name" class="block text-[13px] font-medium text-slate-700 mb-1.5">Nom du rôle</label>
                    <div class="flex items-center gap-2">
                        <input type="text" id="role-name" value="{{ $role->name }}" disabled class="sm:max-w-sm">
                        <x-badge tone="warning">Système</x-badge>
                    </div>
                </div>
            @else
                <x-input name="name" label="Nom du rôle" required placeholder="nom_du_role" :value="old('name', $role->name)" class="sm:max-w-sm" />
            @endif
            <p class="text-[12px] text-slate-500 mt-2">
                <span class="font-semibold">{{ $role->users_count ?? $role->users()->count() }}</span> utilisateur(s) possèdent ce rôle.
                @if($isSystem)
                    Les modifications de permissions s'appliqueront à tous ces utilisateurs.
                @endif
            </p>
        </x-card>


        <x-card title="Permissions" description='Cochez les permissions que ce rôle doit accorder. Les permissions "Futur" correspondent aux modules à venir.'>
            @include('roles._permissions_grid', ['selectedPermissions' => old('permissions', $rolePermissions)])
        </x-card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('roles.index')">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Mettre à jour</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
