@extends('layouts.app')

@section('title', 'Fonds propres (J@DE)')
@section('header', 'Financement')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header
        :title="'Fonds propres — commande ' . optional($financing->order)->order_number"
        description="Référence J@DE et pro forma validée par la DCGFL."
        :back="route('f06.show', $financing)" />

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <form method="POST" action="{{ route('f06.funds-own.update', $financing) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')

        <x-card title="Commande et pro forma">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-input name="jade_order_reference" label="1. Référence de commande J@DE" :value="old('jade_order_reference', $financing->jade_order_reference)" maxlength="50" help="Lettres, chiffres, tirets et barres obliques." />
                <x-form-field label="2. Pro forma validée DCGFL" for="pro_forma_invoice"
                              :help="($financing->pro_forma_invoice_path ? 'Un fichier est déjà enregistré. ' : '') . 'PDF, JPG ou PNG, 10 Mo maximum.'">
                    <input type="file" id="pro_forma_invoice" name="pro_forma_invoice" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[13px]">
                </x-form-field>
            </div>
        </x-card>

        <div class="flex items-center justify-end gap-2">
            <x-btn variant="outline" :href="route('f06.show', $financing)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
