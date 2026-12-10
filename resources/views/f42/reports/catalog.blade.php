@extends('layouts.app')

@section('title', 'F42 - Catalogue')
@section('header', 'Catalogue des référentiels')

@section('content')
<div>
    <x-page-header title="§État 1 — Catalogue des référentiels"
                   :description="$rows->count() . ' référentiels · propriétaire métier et nombre de valeurs'">
        <x-slot name="actions">
            <a href="{{ route('f42.index') }}" class="text-[12px] text-slate-500 hover:text-slate-700">Retour</a>
        </x-slot>
    </x-page-header>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Famille</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Libellé</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Propriétaire</th>
                    <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Valeurs</th>
                    <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">En vigueur</th>
                    <th class="px-4 py-2 text-right text-[11px] font-medium text-slate-400 uppercase">Programmées</th>
                    <th class="px-4 py-2 text-[11px] font-medium text-slate-400 uppercase">Actif</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rows as $r)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 text-[12px] font-medium text-slate-700">{{ $r->family }}</td>
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">
                        <a href="{{ route('f42.show', $r) }}" class="hover:underline text-indigo-600">{{ $r->code }}</a>
                    </td>
                    <td class="px-4 py-2 text-[13px] text-slate-700">{{ $r->label }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-600">{{ $r->owner_direction ?: '—' }}</td>
                    <td class="px-4 py-2 text-right text-[13px] text-slate-700">{{ $r->values_total }}</td>
                    <td class="px-4 py-2 text-right">
                        @if($r->values_active > 0)
                            <span class="text-[12px] text-emerald-600 font-medium">{{ $r->values_active }}</span>
                        @else
                            <span class="text-[12px] text-rose-500">0 ⚠</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right text-[12px] text-amber-600">{{ $r->values_scheduled ?: '—' }}</td>
                    <td class="px-4 py-2 text-[12px]">
                        @if($r->is_active)<span class="text-emerald-600">✓</span>@else<span class="text-slate-400">—</span>@endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
