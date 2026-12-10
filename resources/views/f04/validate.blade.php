@extends('layouts.app')

@section('title', 'Valider sourcing')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-5xl">
    <x-page-header
        title="Valider le sourcing — séance DLA / DCGFL / DBCG"
        description="RG-F04-05 : la validation est collégiale. Un représentant de chaque direction est obligatoire."
        back="{{ route('f04.show', $sourcing) }}" />

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-red-500 bg-red-50/40 p-3 text-[13px] text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <div class="p-5 mb-6 bg-slate-50/60 border border-slate-200">
        <x-section-title title="Récapitulatif" />
        <dl class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-3 text-[13px]">
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Ligne programme</dt>
                <dd class="text-slate-900 font-semibold">{{ $sourcing->programLine->equipment_code ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Quantité programmée</dt>
                <dd class="text-slate-900 font-semibold">{{ $sourcing->programLine->quantity ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Offres saisies</dt>
                <dd class="text-slate-900 font-semibold">{{ $sourcing->offers->count() }} / {{ $minOffers }}<span class="text-slate-500 font-normal"> min</span></dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Écart budget</dt>
                <dd>
                    @if (!is_null($sourcing->budgetary_price_variance))
                        <strong class="text-[13px] {{ abs((float) $sourcing->budgetary_price_variance) > $varianceThreshold ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ number_format((float) $sourcing->budgetary_price_variance, 2) }} %
                        </strong>
                    @else — @endif
                </dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Écart calendrier</dt>
                <dd>
                    @if (is_int($sourcing->target_delivery_variance_days))
                        <strong class="text-[13px] {{ $sourcing->target_delivery_variance_days > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ $sourcing->target_delivery_variance_days > 0 ? '+' : '' }}{{ $sourcing->target_delivery_variance_days }} j
                        </strong>
                    @else — @endif
                </dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Offre retenue</dt>
                <dd class="text-slate-900">
                    @if ($sourcing->retainedOffer)
                        {{ $sourcing->retainedOffer->options_json['dealer_name'] ?? '—' }}
                    @else <span class="text-rose-600">Aucune</span> @endif
                </dd>
            </div>
        </dl>
    </div>

    <form method="POST" action="{{ route('f04.validate', $sourcing) }}" class="space-y-0">
        @csrf

        {{-- Séance tripartite --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Séance tripartite DLA-DCGFL-DBCG</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">
                    RG-F04-05 : la décision est tracée par direction. Sélectionnez au moins
                    1 représentant par direction (DLA, DCGFL, DBCG).
                </p>
            </div>
            <div class="lg:col-span-2 space-y-5">
                <x-input name="validation_session_date" label="Date de la séance" type="date" required
                         :value="old('validation_session_date', now()->toDateString())" />

                @foreach (['DLA', 'DCGFL', 'DBCG'] as $i => $direction)
                    @php
                        $candidates = $sessionCandidates[$direction] ?? collect();
                        $oldValue = collect(old('validation_participants', []))
                            ->where('direction', $direction)
                            ->pluck('user_id')
                            ->toArray();
                    @endphp
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                            Représentants {{ $direction }} <span class="text-rose-500">*</span>
                        </label>
                        @if ($candidates->isEmpty())
                            <p class="text-[12px] text-rose-600">Aucun utilisateur {{ $direction }} actif. Rendez-vous dans l'admin pour en créer.</p>
                        @else
                            <div class="space-y-1.5 border border-slate-200 bg-white p-3 max-h-36 overflow-y-auto">
                                @foreach ($candidates as $u)
                                    <label class="flex items-center gap-2 text-[13px] text-slate-700 hover:text-slate-900">
                                        <input type="checkbox"
                                               name="validation_participants[{{ $direction }}_{{ $loop->index }}][user_id]"
                                               value="{{ $u->id }}"
                                               {{ in_array($u->id, $oldValue) ? 'checked' : '' }}
                                               class="part-checkbox"
                                               data-direction="{{ $direction }}" />
                                        <span>{{ trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->username }}
                                            <span class="text-[11px] text-slate-400">({{ $u->username }})</span></span>
                                    </label>
                                    <input type="hidden"
                                           name="validation_participants[{{ $direction }}_{{ $loop->index }}][direction]"
                                           value="{{ $direction }}" />
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach

                <x-textarea name="comparison_notes" label="Notes / décisions de la séance" rows="3"
                            :value="old('comparison_notes')" />
            </div>
        </div>

        {{-- Quantité validée --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Quantité validée en séance</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">
                    RG-F04-07 / CT-F04-05 : la quantité validée ne peut dépasser la quantité programmée
                    ({{ $sourcing->programLine->quantity ?? '—' }}).
                </p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <x-input name="validated_quantity" label="Quantité validée" type="number" min="1"
                         :max="$sourcing->programLine->quantity ?? null" required
                         :value="old('validated_quantity', $sourcing->programLine->quantity ?? 1)" />
            </div>
        </div>

        {{-- Justification hiérarchique (conditionnelle) --}}
        @if (abs((float) ($sourcing->budgetary_price_variance ?? 0)) > $varianceThreshold)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200 bg-rose-50/30">
            <div>
                <p class="text-[13px] font-semibold text-rose-700">Justification supérieur hiérarchique</p>
                <p class="text-[12px] text-rose-500 mt-1 leading-relaxed">
                    RG-F04-06 : écart {{ number_format((float) $sourcing->budgetary_price_variance, 2) }} %
                    dépasse le seuil ±{{ $varianceThreshold }} %. Justification obligatoire.
                </p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <label class="block text-[11px] font-semibold text-rose-600 uppercase tracking-wider mb-1.5">Motif détaillé <span class="text-rose-500">*</span></label>
                <textarea name="supervisor_approval_motif" rows="3" required
                          class="w-full px-3 py-2 border border-rose-200 focus:border-rose-500 focus:outline-none focus:ring-0 text-[13px] text-slate-900">{{ old('supervisor_approval_motif') }}</textarea>
            </div>
        </div>
        @endif

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" href="{{ route('f04.show', $sourcing) }}">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Valider définitivement</x-btn>
        </div>
    </form>
</div>
@endsection
