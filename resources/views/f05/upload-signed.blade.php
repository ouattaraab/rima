@extends('layouts.app')

@section('title', 'Upload PDF signé')
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-page-header title="Upload du PDF signé — {{ $order->order_number }} v{{ $version->version_number }}" description="RG-F05-09 — Seuls les utilisateurs disposant de la permission order.sign peuvent uploader la signature scannée." back="{{ route('f05.show', $order) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f05.versions.uploadSigned', [$order, $version]) }}" enctype="multipart/form-data" class="p-6 space-y-5">
        @csrf
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Fichier PDF signé <span class="text-rose-500">*</span></label>
            <input type="file" name="signed_file" accept=".pdf" required
                   class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
            <p class="mt-1 text-[12px] text-slate-500">PDF uniquement, max 20 Mo.</p>
        </div>

        <x-input name="signed_by" label="Signataire (Nom, Poste)" required placeholder="Ex : M. KOUASSI, Directeur DLA" />

        <x-input name="signed_at" label="Date de signature" type="date" :value="now()->toDateString()" :max="now()->toDateString()" />

        <div class="flex items-center justify-end gap-3 pt-3">
            <x-btn variant="secondary" href="{{ route('f05.show', $order) }}">Annuler</x-btn>
            <x-btn type="submit" icon="upload-02">Uploader</x-btn>
        </div>
    </form>
</div>
@endsection
