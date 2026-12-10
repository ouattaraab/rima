@extends('layouts.app')

@section('title', 'Fonds propres (J@DE)')
@section('header', 'Financement')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-page-header
        title="Fonds propres — commande {{ optional($financing->order)->order_number }}"
        description="Référence J@DE et pro forma validée DCGFL."
        back="{{ route('f06.show', $financing) }}" />

    <form method="POST" action="{{ route('f06.funds-own.update', $financing) }}" enctype="multipart/form-data" class="space-y-0">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Référence commande</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Hypothèse MVP1 : saisie manuelle (interface INT-05 automatisée en MVP2).</p>
            </div>
            <div class="lg:col-span-2">
                <x-input name="jade_order_reference" label="1. Référence commande J@DE" :value="old('jade_order_reference', $financing->jade_order_reference)" maxlength="50" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Pro forma</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">PDF, JPG ou PNG — max 10 Mo.</p>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">2. Pro forma validée DCGFL</label>
                <input type="file" name="pro_forma_invoice" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                @if($financing->pro_forma_invoice_path)
                    <p class="mt-1 text-[12px] text-emerald-600">Fichier déjà uploadé.</p>
                @endif
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f06.show', $financing) }}">Retour</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
@endsection
