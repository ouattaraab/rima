@extends('layouts.app')

@section('title', 'Nouveau rôle')
@section('header', 'Nouveau rôle')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Nouveau rôle" :back="route('roles.index')" />

    <form action="{{ route('roles.store') }}" method="POST">
        @csrf

        <x-form-section title="Identité du rôle" description="Nom unique identifiant ce rôle dans le système. Utilisez des noms explicites (ex: gestionnaire_carburant).">
            <x-input name="name" label="Nom du rôle" required placeholder="nom_du_role" :value="old('name')" class="sm:max-w-sm" />
        </x-form-section>

        <x-form-section title="Permissions" description='Sélectionnez les permissions à accorder à ce rôle. Les permissions marquées "Futur" correspondent aux modules non encore développés.'>
            @include('roles._permissions_grid', ['selectedPermissions' => old('permissions', [])])
        </x-form-section>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('roles.index') }}">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Créer le rôle</x-btn>
        </div>
    </form>
</div>
@endsection
