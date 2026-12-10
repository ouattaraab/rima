@extends('layouts.app')

@section('title', 'Modifier demande ' . $request->request_number)
@section('header', 'Modifier la demande')

@php
    use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
    use App\Domain\Incorporation\Models\OutOfBudgetRequest;
    $attachmentLabels = OutOfBudgetAttachment::ATTACHMENT_TYPES;
@endphp

@section('content')
<x-page-header title="Modifier la demande {{ $request->request_number }}" :back="route('f03.show', $request)" />

<div class="mx-auto max-w-4xl">
    @if ($errors->any())
        <div class="mb-4">
            <x-alert type="danger" title="Validation impossible">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('f03.update', $request) }}" enctype="multipart/form-data" class="space-y-0">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Type & motivation</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="need_type" label="Nature du besoin">
                    @foreach (OutOfBudgetRequest::NATURES as $key => $label)
                        <option value="{{ $key }}" @selected(old('need_type', $request->need_type) === $key)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-select name="motif" label="Motif">
                    @foreach (OutOfBudgetRequest::MOTIFS as $key => $label)
                        <option value="{{ $key }}" @selected(old('motif', $request->motif) === $key)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-textarea name="detailed_justification" label="Justification détaillée" rows="4" :value="old('detailed_justification', $request->detailed_justification)" class="sm:col-span-2" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Volume & délai</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input name="requesting_direction" label="Direction" :value="old('requesting_direction', $request->requesting_direction)" maxlength="50" />
                <x-input name="quantity" label="Quantité" type="number" :value="old('quantity', $request->quantity)" min="1" />
                <x-input name="unit_estimate" label="Budget unitaire (FCFA)" type="number" :value="old('unit_estimate', $request->unit_estimate)" min="0.01" step="0.01" />
                <x-input name="desired_delivery_date" label="Date souhaitée" type="date" :value="old('desired_delivery_date', $request->desired_delivery_date?->format('Y-m-d'))" />
                <x-input name="category_code" label="Catégorie" :value="old('category_code', $request->category_code)" maxlength="50" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Nouvelles pièces</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Ajouter d'autres pièces jointes à la demande.</p>
            </div>
            <div class="lg:col-span-2">
                <div x-data="{ items: [] }">
                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="flex gap-2 mb-2">
                            <select :name="'new_attachments['+idx+'][type]'" class="filter-input text-[13px]">
                                @foreach ($attachmentLabels as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="file" :name="'new_attachments['+idx+'][file]'"
                                   class="flex-1 text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[12px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                            <button type="button" @click="items.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 text-lg">×</button>
                        </div>
                    </template>
                    <button type="button" @click="items.push({})" class="text-[12px] text-[#2DB56B] hover:text-[#009845] underline mt-2">+ Ajouter une pièce</button>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f03.show', $request)">Annuler</x-btn>
            <x-btn type="submit" icon="tick-02">Enregistrer</x-btn>
        </div>
    </form>
</div>
@endsection
