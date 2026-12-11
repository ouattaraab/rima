@extends('layouts.app')

@section('title', 'Valider le sourcing')
@section('header', 'Sourcing véhicules')

@section('content')
<div class="mx-auto max-w-5xl">
<div>
    <x-page-header
        title="Valider le sourcing"
        description="Validation collégiale : au moins un représentant de chaque direction (DLA, DCGFL, DBCG)."
        :back="route('f04.show', $sourcing)" />

    <div class="space-y-4">
        @if ($errors->any())
            <x-alert type="danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
        @endif

        <x-card title="Récapitulatif">
            <dl class="prima-dl">
                <div><dt>Ligne programme</dt><dd class="font-semibold">{{ $sourcing->programLine->equipment_code ?? '—' }}</dd></div>
                <div><dt>Quantité programmée</dt><dd>{{ $sourcing->programLine->quantity ?? '—' }}</dd></div>
                <div><dt>Offres saisies</dt><dd>{{ $sourcing->offers->count() }} (minimum {{ $minOffers }})</dd></div>
                <div><dt>Offre retenue</dt><dd>
                    @if ($sourcing->retainedOffer)
                        {{ $sourcing->retainedOffer->options_json['dealer_name'] ?? '—' }}
                    @else <x-badge tone="danger">Aucune</x-badge> @endif
                </dd></div>
                <div><dt>Écart budget</dt><dd>
                    @if (! is_null($sourcing->budgetary_price_variance))
                        <strong class="{{ abs((float) $sourcing->budgetary_price_variance) > $varianceThreshold ? 'text-rose-700' : '' }}">{{ number_format((float) $sourcing->budgetary_price_variance, 2, ',', ' ') }} %</strong>
                    @else — @endif
                </dd></div>
                <div><dt>Écart calendrier</dt><dd>
                    @if (is_int($sourcing->target_delivery_variance_days))
                        <strong class="{{ $sourcing->target_delivery_variance_days > 0 ? 'text-rose-700' : '' }}">{{ $sourcing->target_delivery_variance_days > 0 ? '+' : '' }}{{ $sourcing->target_delivery_variance_days }} j</strong>
                    @else — @endif
                </dd></div>
            </dl>
        </x-card>

        <form method="POST" action="{{ route('f04.validate', $sourcing) }}" class="space-y-4"
              data-confirm="La validation est définitive : les offres ne pourront plus être modifiées." data-confirm-title="Valider le sourcing ?" data-confirm-label="Valider">
            @csrf

            <x-card title="Séance DLA, DCGFL et DBCG">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <x-input name="validation_session_date" label="Date de la séance" type="date" required
                             :value="old('validation_session_date', now()->toDateString())" />
                    <x-input name="validated_quantity" label="Quantité validée" type="number" min="1"
                             :max="$sourcing->programLine->quantity ?? null" required
                             :value="old('validated_quantity', $sourcing->programLine->quantity ?? 1)"
                             :help="'Au plus ' . ($sourcing->programLine->quantity ?? '—') . ' (quantité programmée).'" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                    @foreach (['DLA', 'DCGFL', 'DBCG'] as $direction)
                        @php
                            $candidates = $sessionCandidates[$direction] ?? collect();
                            $oldValue = collect(old('validation_participants', []))
                                ->where('direction', $direction)
                                ->pluck('user_id')
                                ->toArray();
                        @endphp
                        <fieldset>
                            <legend class="block text-[13px] font-medium text-slate-700 mb-1.5">Représentants {{ $direction }} <span class="text-rose-700">*</span></legend>
                            @if ($candidates->isEmpty())
                                <p class="text-[12px] text-rose-700">Aucun utilisateur {{ $direction }} actif. Demandez à un administrateur d'en créer un.</p>
                            @else
                                <div class="space-y-1.5 rounded-md bg-white p-3 max-h-40 overflow-y-auto">
                                    @foreach ($candidates as $u)
                                        {{-- La direction n'est envoyée que pour les personnes cochées. --}}
                                        <div x-data="{ present: {{ in_array($u->id, $oldValue) ? 'true' : 'false' }} }">
                                            <label class="flex items-center gap-2 text-[13px] text-slate-700 cursor-pointer">
                                                <input type="checkbox"
                                                       name="validation_participants[{{ $direction }}_{{ $loop->index }}][user_id]"
                                                       value="{{ $u->id }}"
                                                       x-model="present"
                                                       class="part-checkbox"
                                                       data-direction="{{ $direction }}" />
                                                <span>{{ trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->username }}
                                                    <span class="text-[11px] text-slate-400">({{ $u->username }})</span></span>
                                            </label>
                                            <input type="hidden"
                                                   name="validation_participants[{{ $direction }}_{{ $loop->index }}][direction]"
                                                   value="{{ $direction }}" :disabled="!present" />
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </fieldset>
                    @endforeach
                </div>

                <x-textarea name="comparison_notes" label="Notes et décisions de la séance" rows="3" :value="old('comparison_notes')" class="mt-3" />
            </x-card>

            @if (abs((float) ($sourcing->budgetary_price_variance ?? 0)) > $varianceThreshold)
                <x-card title="Justification du supérieur hiérarchique">
                    <x-alert type="warning" class="mb-3">L'écart de {{ number_format((float) $sourcing->budgetary_price_variance, 2, ',', ' ') }} % dépasse le seuil de ±{{ $varianceThreshold }} %. La justification est obligatoire.</x-alert>
                    <x-textarea name="supervisor_approval_motif" label="Motif détaillé" required rows="2" />
                </x-card>
            @endif

            <div class="flex items-center justify-end gap-2">
                <x-btn variant="outline" :href="route('f04.show', $sourcing)">Annuler</x-btn>
                <x-btn type="submit" icon="checkmark-circle-02">Valider définitivement</x-btn>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
