@extends('layouts.app')

@section('title', 'Nouvel utilisateur')
@section('header', 'Nouvel utilisateur')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Nouvel utilisateur" :back="route('users.index')" />

    <form action="{{ route('users.store') }}" method="POST">
        @csrf

        <x-form-section title="Identité" description="Nom et prénom de l'utilisateur tels qu'ils apparaîtront dans le système.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="first_name" label="Prénom" required placeholder="Prénom" :value="old('first_name')" />
                <x-input name="last_name" label="Nom" required placeholder="Nom de famille" :value="old('last_name')" />
                <x-input type="tel" name="phone" label="Téléphone" placeholder="+225 XX XX XX XX XX" :value="old('phone')" class="sm:col-span-2" />
            </div>
        </x-form-section>

        <x-form-section title="Compte" description="Identifiants de connexion. Le mot de passe doit contenir au moins 8 caractères.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="username" label="Nom d'utilisateur" required placeholder="nom.utilisateur" :value="old('username')" />
                <x-input type="email" name="email" label="Email" required placeholder="utilisateur@exemple.com" :value="old('email')" />
            </div>
            <x-input type="password" name="password" label="Mot de passe" required placeholder="Minimum 8 caractères" class="sm:max-w-sm" />
        </x-form-section>

        <x-form-section title="Rôle & affectation" description="Définit les permissions et le périmètre d'action de l'utilisateur dans le système.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
            <x-input name="region" label="Région" placeholder="Région d'affectation" :value="old('region')" class="sm:max-w-sm" />
        </x-form-section>

        @include('users._permissions_section', ['selectedRole' => old('role', '')])

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('users.index') }}">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Créer l'utilisateur</x-btn>
        </div>
    </form>
</div>
@endsection
