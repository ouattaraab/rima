@extends('layouts.app')

@section('title', 'Nouveau rôle')
@section('header', 'Nouveau rôle')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Nouveau rôle" :back="route('roles.index')" />

    <form action="{{ route('roles.store') }}" method="POST" class="space-y-4">
        @csrf

        <x-card title="Identité du rôle" description="Nom unique et explicite, par exemple gestionnaire_carburant.">
            <x-input name="name" label="Nom du rôle" required placeholder="nom_du_role" :value="old('name')" class="sm:max-w-sm" />
        </x-card>

        <x-card title="Permissions" description='Sélectionnez les permissions à accorder à ce rôle. Les permissions marquées "Futur" correspondent aux modules non encore développés.'>
            @include('roles._permissions_grid', ['selectedPermissions' => old('permissions', [])])
        </x-card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('roles.index')">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Créer le rôle</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
