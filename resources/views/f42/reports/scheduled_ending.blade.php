@extends('layouts.app')

@section('title', 'Échéances des référentiels')
@section('header', 'Valeurs programmées et fins d\'effet')

@section('content')
<x-page-header title="Échéances" description="Valeurs programmées et valeurs dont l'effet se termine bientôt." />

@include('f42.partials.nav')

<x-filters :keys="['horizon_days']">
    <select name="horizon_days" aria-label="Horizon des fins d'effet">
        @foreach(collect([30, 60, 90, 180, 365, $horizonDays])->unique()->sort() as $jours)
            <option value="{{ $jours }}" @selected((int) $horizonDays === $jours)>Fins d'effet sous {{ $jours }} jours</option>
        @endforeach
    </select>
</x-filters>

<div class="space-y-4">
    <section>
        <h3 class="text-[15px] font-bold text-slate-900 mb-2">Programmées ({{ $scheduled->count() }})</h3>
        @if($scheduled->isEmpty())
            <x-empty-state title="Aucune valeur programmée" icon="calendar-03" />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Référentiel</th>
                        <th>Code</th>
                        <th>Entrée en vigueur prévue</th>
                        <th>Propriétaire</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($scheduled as $v)
                        <tr>
                            <td>{{ optional($v->referential)->code }}</td>
                            <td class="font-mono">{{ $v->code }}</td>
                            <td class="whitespace-nowrap">{{ $v->effective_from?->format('d/m/Y') }}</td>
                            <td>{{ $v->owner_metier }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </section>

    <section>
        <h3 class="text-[15px] font-bold text-slate-900 mb-2">Fin d'effet sous {{ $horizonDays }} jours ({{ $endingSoon->count() }})</h3>
        @if($endingSoon->isEmpty())
            <x-empty-state title="Aucune fin d'effet sur cette période" icon="checkmark-circle-02" />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Référentiel</th>
                        <th>Code</th>
                        <th>Fin d'effet</th>
                        <th>Version suivante</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($endingSoon as $v)
                        <tr>
                            <td>{{ optional($v->referential)->code }}</td>
                            <td class="font-mono">{{ $v->code }}</td>
                            <td class="whitespace-nowrap">{{ $v->effective_to?->format('d/m/Y') }}</td>
                            <td><x-badge :tone="$v->has_next ? 'success' : 'danger'">{{ $v->has_next ? 'Programmée' : 'Aucune' }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </section>
</div>
@endsection
