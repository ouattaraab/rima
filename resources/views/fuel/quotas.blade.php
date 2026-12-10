@extends('layouts.app')

@section('title', 'Quotas carburant')
@section('header', 'Quotas carburant')

@section('content')
<div class="space-y-5" x-data="{ showCreateModal: false }">
    <x-page-header title="Quotas carburant" :back="route('fuel.index')" />

    <div class="flex items-center justify-between">
        <p class="text-[13px] text-slate-500"><span class="font-semibold text-slate-900">{{ $quotas->total() }}</span> quota(s)</p>
        @can('carburant.create')
        <button @@click="showCreateModal = true" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Nouveau quota
        </button>
        @endcan
    </div>

    {{-- Tableau --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead>
                <tr class="bg-slate-50">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Entite</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Periode</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase">Quota (L)</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase">Utilise (L)</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase">Progression</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($quotas as $quota)
                @php
                    $pct = $quota->usage_percentage;
                    $barColor = $pct > 100 ? 'bg-red-500' : ($pct >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
                    $textColor = $pct > 100 ? 'text-red-600' : ($pct >= 80 ? 'text-amber-600' : 'text-emerald-600');
                @endphp
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-3 text-[13px]">
                        <span class="font-medium text-slate-900">
                            @if($quota->quotable)
                                {{ $quota->quotable->name ?? $quota->quotable->registration_number ?? $quota->quotable_id }}
                            @else
                                {{ $quota->quotable_id }}
                            @endif
                        </span>
                        <span class="text-[11px] text-slate-500 ml-1">
                            ({{ class_basename($quota->quotable_type) }})
                        </span>
                    </td>
                    <td class="px-4 py-3 text-[13px] text-slate-600">
                        {{ $quota->period_type_label }} : {{ $quota->period_start->format('d/m/Y') }} - {{ $quota->period_end->format('d/m/Y') }}
                    </td>
                    <td class="px-4 py-3 text-[13px] text-right font-medium text-slate-900">{{ number_format($quota->quota_liters, 0, ',', ' ') }}</td>
                    <td class="px-4 py-3 text-[13px] text-right font-medium {{ $textColor }}">{{ number_format($quota->usage, 0, ',', ' ') }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="{{ $barColor }} h-full rounded-full transition-all" style="width: {{ min($pct, 100) }}%"></div>
                            </div>
                            <span class="text-[11px] font-semibold {{ $textColor }} w-12 text-right">{{ $pct }}%</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-right">
                        @can('carburant.create')
                        <form method="POST" action="{{ route('fuel.quotas.destroy', $quota->id) }}" class="inline" onsubmit="return confirm('Supprimer ce quota ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-500 hover:text-red-700 text-[12px]">Supprimer</button>
                        </form>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center text-slate-400 text-[13px]">
                        Aucun quota defini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($quotas->hasPages())
    <div class="flex justify-center">{{ $quotas->links() }}</div>
    @endif

    {{-- Modal creation quota --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @@keydown.escape.window="showCreateModal = false">
        <div class="bg-white  shadow-xl w-full max-w-md p-6" @@click.away="showCreateModal = false"
             x-data="{ entityType: 'vehicle' }">
            <h3 class="text-[15px] font-bold text-slate-900 mb-4">Nouveau quota carburant</h3>
            <form method="POST" action="{{ route('fuel.quotas.store') }}" class="space-y-3">
                @csrf

                <x-select name="quotable_type" label="Type d'entite" required x-model="entityType">
                    <option value="vehicle">Vehicule</option>
                    <option value="direction">Direction</option>
                    <option value="structure">Structure</option>
                </x-select>

                <div x-show="entityType === 'vehicle'">
                    <x-select name="quotable_id" label="Vehicule" placeholder="— Selectionner —">
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->registration_number }} - {{ $v->brand }} {{ $v->model }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div x-show="entityType === 'direction'">
                    <x-select name="quotable_id" label="Direction" placeholder="— Selectionner —">
                        @foreach($directions as $dir)
                            <option value="{{ $dir->id }}">{{ $dir->name }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div x-show="entityType === 'structure'">
                    <x-select name="quotable_id" label="Structure" placeholder="— Selectionner —">
                        @foreach($structures as $s)
                            <option value="{{ $s->id }}">{{ $s->code }} - {{ $s->name }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-select name="period_type" label="Periode" required>
                        <option value="monthly">Mensuel</option>
                        <option value="quarterly">Trimestriel</option>
                        <option value="yearly">Annuel</option>
                    </x-select>
                    <x-input type="number" name="quota_liters" label="Quota (litres)" min="1" required placeholder="500" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-input type="date" name="period_start" label="Date debut" required :value="now()->startOfMonth()->format('Y-m-d')" />
                    <x-input type="date" name="period_end" label="Date fin" required :value="now()->endOfMonth()->format('Y-m-d')" />
                </div>

                <x-input type="number" name="quota_amount" label="Budget (FCFA)" min="0" placeholder="Optionnel" />

                <div class="flex items-center justify-end gap-3 mt-5">
                    <x-btn type="button" variant="secondary" size="sm" @click="showCreateModal = false">Annuler</x-btn>
                    <x-btn type="submit" variant="primary" size="sm">Creer</x-btn>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
