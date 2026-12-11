@extends('layouts.app')

@section('title', 'Nouvel utilisateur')
@section('header', 'Nouvel utilisateur')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Nouvel utilisateur" :back="route('users.index')" />

    <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
        @csrf

        <x-card title="Identité" description="Nom et prénom de l'utilisateur tels qu'ils apparaîtront dans le système.">
            <div class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="first_name" label="Prénom" required placeholder="Prénom" :value="old('first_name')" />
                <x-input name="last_name" label="Nom" required placeholder="Nom de famille" :value="old('last_name')" />
                <x-input type="tel" name="phone" label="Téléphone" placeholder="+225 XX XX XX XX XX" :value="old('phone')" />
            </div>
            </div>
        </x-card>

        <x-card title="Compte" description="Identifiants de connexion. Le mot de passe doit contenir au moins 8 caractères.">
            <div class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="username" label="Nom d'utilisateur" required placeholder="nom.utilisateur" :value="old('username')" />
                <x-input type="email" name="email" label="E-mail" required placeholder="utilisateur@exemple.com" :value="old('email')" />
            </div>
            <x-input type="password" name="password" label="Mot de passe" required placeholder="Minimum 8 caractères" class="md:max-w-sm" />
            </div>
        </x-card>

        <x-card title="Rôle & affectation" description="Définit les permissions et le périmètre d'action de l'utilisateur dans le système.">
            <div class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-select name="role" label="Rôle" required placeholder="Sélectionner un rôle" @change="$dispatch('role-changed', { role: $el.value })">
                    @foreach($roles as $r)
                        <option value="{{ $r->name }}" @selected(old('role') === $r->name)>{{ $r->name }}</option>
                    @endforeach
                </x-select>
                <x-select name="organization" label="Organisation" required placeholder="Sélectionner">
                    <option value="CIDEC" @selected(old('organization') === 'CIDEC')>CIDEC</option>
                    <option value="SODECI" @selected(old('organization') === 'SODECI')>SODECI</option>
                </x-select>
            </div>
            <x-input name="region" label="Région" required placeholder="Région d'affectation" :value="old('region')" class="md:max-w-sm" />
            </div>
        </x-card>

        @include('users._permissions_section', ['selectedRole' => old('role', '')])

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('users.index')">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Créer l'utilisateur</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
