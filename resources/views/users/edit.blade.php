@extends('layouts.app')

@section('title', 'Modifier utilisateur')
@section('header', 'Modifier utilisateur')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header title="Modifier utilisateur" :back="route('users.index')" />

    <form action="{{ route('users.update', $user->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <x-card title="Identité" description="Nom et prénom de l'utilisateur tels qu'ils apparaîtront dans le système.">
            <div class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="first_name" label="Prénom" required :value="old('first_name', $user->first_name)" />
                <x-input name="last_name" label="Nom" required :value="old('last_name', $user->last_name)" />
                <x-input type="tel" name="phone" label="Téléphone" placeholder="+225 XX XX XX XX XX" :value="old('phone', $user->phone)" />
            </div>
            </div>
        </x-card>

        <x-card title="Compte" description="Identifiants de connexion. Laissez le mot de passe vide pour ne pas le modifier.">
            <div class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="username" label="Nom d'utilisateur" required :value="old('username', $user->username)" />
                <x-input type="email" name="email" label="E-mail" required :value="old('email', $user->email)" />
            </div>
            <x-input type="password" name="password" label="Nouveau mot de passe" placeholder="Laisser vide pour ne pas modifier" class="md:max-w-sm" />
            </div>
        </x-card>

        <x-card title="Rôle & affectation" description="Définit les permissions et le périmètre d'action de l'utilisateur dans le système.">
            <div class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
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
            <x-input name="region" label="Région" required placeholder="Région d'affectation" :value="old('region', $user->region)" class="md:max-w-sm" />
            </div>
        </x-card>

        @include('users._permissions_section', ['selectedRole' => old('role', $user->role)])

        <x-card title="Statut du compte" description="Désactiver le compte empêchera l'utilisateur de se connecter.">
            <div class="space-y-3">
            <input type="hidden" name="is_active" value="0">
            <label for="is_active" class="inline-flex items-center gap-2 cursor-pointer select-none text-[13px] text-slate-700">
                <input type="checkbox" name="is_active" value="1" id="is_active" class="w-4 h-4 accent-[#2DB56B]" @checked(old('is_active', $user->is_active))>
                Compte actif
            </label>
            </div>
        </x-card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('users.index')">Annuler</x-btn>
            <x-btn type="submit" variant="primary">Mettre à jour</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
