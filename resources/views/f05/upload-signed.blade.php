@extends('layouts.app')

@section('title', 'Joindre la version signée')
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header :title="'Version signée — ' . $order->order_number . ' v' . $version->version_number" description="Scan de la lettre signée par le signataire mandaté." :back="route('f05.show', $order)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f05.versions.uploadSigned', [$order, $version]) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <x-card>
            <div class="space-y-3">
                <x-form-field label="Fichier PDF signé" for="signed_file" required help="PDF uniquement, 20 Mo maximum.">
                    <input type="file" id="signed_file" name="signed_file" accept=".pdf" required class="w-full text-[13px]">
                </x-form-field>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <x-input name="signed_by" label="Signataire (nom, poste)" required placeholder="Ex : M. KOUASSI, Directeur DLA" />
                    <x-input name="signed_at" label="Date de signature" type="date" :value="now()->toDateString()" :max="now()->toDateString()" />
                </div>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f05.show', $order)">Annuler</x-btn>
            <x-btn type="submit" icon="upload-02">Joindre le fichier</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
