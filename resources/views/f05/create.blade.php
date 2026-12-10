@extends('layouts.app')

@section('title', 'Nouvelle lettre de commande')
@section('header', 'Lettres de commande')

@section('content')
<div class="mx-auto max-w-5xl" x-data="{ dealer: '', selected: [] }">
    <x-page-header title="Nouvelle lettre de commande" description="RG-F05-01 : une commande regroupe des sourcings validés du même concessionnaire." back="{{ route('f05.index') }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">{{ session('error') }}</div>
    @endif

    @if ($validatedSourcings->isEmpty())
        <x-empty-state
            title="Aucun sourcing validé disponible"
            description="Validez un sourcing dans la section Sourcing véhicules avant de créer une commande."
            icon="search-01"
            actionLabel="Aller aux sourcings"
            :actionHref="route('f04.index')" />
    @else
        <form method="POST" action="{{ route('f05.store') }}" class="space-y-0">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Concessionnaire</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Sélectionnez le concessionnaire de la commande.</p>
                </div>
                <div class="lg:col-span-2">
                    <x-select name="dealer_id" label="Concessionnaire" placeholder="— Choisir —" required x-model="dealer">
                        @foreach ($validatedSourcings as $dealerId => $sourcings)
                            <option value="{{ $dealerId }}">{{ $dealerId }} ({{ $sourcings->count() }} sourcing{{ $sourcings->count() > 1 ? 's' : '' }})</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
                <div>
                    <p class="text-[13px] font-semibold text-slate-900">Financement & livraison</p>
                    <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Modalités économiques et calendrier souhaité.</p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-select name="financing_mode" label="Mode de financement" required :options="['funds_own' => 'Fonds propres', 'credit_bail' => 'Crédit-bail']" />
                    <x-input name="expected_delivery_date" label="Date de livraison souhaitée" type="date" :min="now()->toDateString()" />
                    <x-textarea name="delivery_terms" label="Cadence de livraison" rows="2" placeholder="Ex : 10 véhicules au T1, 10 au T2…" class="sm:col-span-2" />
                </div>
            </div>

            <div class="py-8 border-b border-slate-200">
                <x-section-title title="Sourcings à intégrer" />

                @foreach ($validatedSourcings as $dealerId => $sourcings)
                    <div x-show="dealer === '{{ $dealerId }}'" class="border border-slate-200" style="display:none">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50/50">
                                    <tr>
                                        <th class="px-3 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide w-10"></th>
                                        <th class="px-3 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Ligne programme</th>
                                        <th class="px-3 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Modèle</th>
                                        <th class="px-3 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Prix</th>
                                        <th class="px-3 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Qté</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($sourcings as $sourcing)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="px-3 py-2"><input type="checkbox" name="sourcing_ids[]" value="{{ $sourcing->id }}" class="accent-[#2DB56B]" /></td>
                                        <td class="px-3 py-2 text-[13px] text-slate-700 border-l border-slate-100">{{ $sourcing->programLine?->equipment_code ?? '—' }}</td>
                                        <td class="px-3 py-2 text-[12px] font-mono text-slate-700 border-l border-slate-100">{{ $sourcing->proposed_model_code }}</td>
                                        <td class="px-3 py-2 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $sourcing->retained_price, 0, ',', ' ') }}</td>
                                        <td class="px-3 py-2 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $sourcing->programLine?->quantity ?? 1 }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
                <template x-if="!dealer"><p class="text-[13px] text-slate-500">Sélectionnez d'abord un concessionnaire.</p></template>
            </div>

            <div class="flex items-center justify-end gap-3 pt-6">
                <x-btn variant="secondary" href="{{ route('f05.index') }}">Annuler</x-btn>
                <x-btn type="submit" icon="plus-sign">Créer la commande</x-btn>
            </div>
        </form>
    @endif
</div>
@endsection
