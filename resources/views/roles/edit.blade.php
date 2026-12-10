@extends('layouts.app')

@section('title', 'Modifier le rôle')
@section('header', 'Modifier le rôle')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Modifier le rôle" :back="route('roles.index')" />

    <form action="{{ route('roles.update', $role->id) }}" method="POST">
        @csrf
        @method('PUT')

        <x-form-section title="Identité du rôle" :description="$isSystem ? 'Ce rôle système ne peut pas être renommé. Vous pouvez modifier ses permissions.' : 'Nom unique identifiant ce rôle dans le système.'">
            @if($isSystem)
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Nom du rôle</label>
                    <div class="flex items-center gap-2">
                        <input type="text" value="{{ $role->name }}" disabled
                            class="filter-input w-full text-[13px] bg-slate-50 text-slate-500 sm:max-w-sm cursor-not-allowed">
                        <x-badge tone="warning">Système</x-badge>
                    </div>
                </div>
            @else
                <x-input name="name" label="Nom du rôle" required placeholder="nom_du_role" :value="old('name', $role->name)" class="sm:max-w-sm" />
            @endif
        </x-form-section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-4 border-t border-slate-100 bg-slate-50/30">
            <div></div>
            <div class="lg:col-span-2">
                <p class="text-[12px] text-slate-500">
                    <span class="font-medium">{{ $role->users_count ?? $role->users()->count() }}</span> utilisateur(s) possèdent ce rôle.
                    @if($isSystem)
                        Les modifications de permissions s'appliqueront à tous ces utilisateurs.
                    @endif
                </p>
            </div>
        </div>

        <x-form-section title="Permissions" description='Cochez les permissions que ce rôle doit accorder. Les permissions "Futur" correspondent aux modules à venir.'>
            @include('roles._permissions_grid', ['selectedPermissions' => old('permissions', $rolePermissions)])
        </x-form-section>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('roles.index') }}">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Mettre à jour</x-btn>
        </div>
    </form>
</div>
@endsection
