@extends('layouts.app')

@section('title', 'Modifier utilisateur')
@section('header', 'Modifier utilisateur')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header title="Modifier utilisateur" :back="route('users.index')" />

    <form action="{{ route('users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')

        <x-form-section title="Identité" description="Nom et prénom de l'utilisateur tels qu'ils apparaîtront dans le système.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="first_name" label="Prénom" required :value="old('first_name', $user->first_name)" />
                <x-input name="last_name" label="Nom" required :value="old('last_name', $user->last_name)" />
                <x-input type="tel" name="phone" label="Téléphone" placeholder="+225 XX XX XX XX XX" :value="old('phone', $user->phone)" class="sm:col-span-2" />
            </div>
        </x-form-section>

        <x-form-section title="Compte" description="Identifiants de connexion. Laissez le mot de passe vide pour ne pas le modifier.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="username" label="Nom d'utilisateur" required :value="old('username', $user->username)" />
                <x-input type="email" name="email" label="Email" required :value="old('email', $user->email)" />
            </div>
            <x-input type="password" name="password" label="Nouveau mot de passe" placeholder="Laisser vide pour ne pas modifier" class="sm:max-w-sm" />
        </x-form-section>

        <x-form-section title="Rôle & affectation" description="Définit les permissions et le périmètre d'action de l'utilisateur dans le système.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="role" label="Rôle" required placeholder="Sélectionner un rôle" @change="$dispatch('role-changed', { role: $el.value })">
                    @foreach($roles as $r)
                        <option value="{{ $r->name }}" @selected(old('role', $user->role) === $r->name)>{{ $r->name }}</option>
                    @endforeach
                </x-select>
                <x-select name="organization" label="Organisation" required placeholder="Sélectionner">
                    <option value="CIDEC" @selected(old('organization', $user->organization) === 'CIDEC')>CIDEC</option>
                    <option value="SODECI" @selected(old('organization', $user->organization) === 'SODECI')>SODECI</option>
                </x-select>
            </div>
            <x-input name="region" label="Région" placeholder="Région d'affectation" :value="old('region', $user->region)" class="sm:max-w-sm" />
        </x-form-section>

        @include('users._permissions_section', ['selectedRole' => old('role', $user->role)])

        <x-form-section title="Statut du compte" description="Désactiver le compte empêchera l'utilisateur de se connecter.">
            <input type="hidden" name="is_active" value="0">
            <label for="is_active" class="relative inline-flex items-center cursor-pointer" x-data="{ checked: {{ old('is_active', $user->is_active) ? 'true' : 'false' }} }">
                <input type="checkbox" name="is_active" value="1" id="is_active" class="sr-only peer" {{ old('is_active', $user->is_active) ? 'checked' : '' }} @change="checked = $el.checked">
                <div class="w-9 h-5 bg-slate-200 peer-checked:bg-[#2DB56B] transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:w-4 after:h-4 after:transition-all peer-checked:after:translate-x-full"></div>
                <span class="ml-3 text-[13px] text-slate-600" x-text="checked ? 'Actif' : 'Inactif'"></span>
            </label>
        </x-form-section>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('users.index') }}">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Mettre à jour</x-btn>
        </div>
    </form>
</div>
@endsection
