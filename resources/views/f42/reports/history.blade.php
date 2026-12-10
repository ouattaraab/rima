@extends('layouts.app')

@section('title', 'F42 - Historique')
@section('header', 'Historique des versions')

@section('content')
<div>
    <x-page-header title="§État 3 — Historique des versions"
                   :description="$referential ? 'Référentiel ' . $referential->code . ' · ' . $versions->count() . ' version(s)' : 'Sélectionner un référentiel'">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <select name="referential_code" onchange="this.form.submit()" class="rounded-lg border-slate-200 text-[13px]">
                    <option value="">— Référentiel —</option>
                    @foreach($referentials as $r)
                        <option value="{{ $r->code }}" @selected($referentialCode===$r->code)>{{ $r->code }} — {{ $r->label }}</option>
                    @endforeach
                </select>
                <input type="text" name="value_code" value="{{ $valueCode }}" placeholder="code valeur (facultatif)" class="rounded-lg border-slate-200 text-[13px]">
                <button type="submit" class="rounded-full bg-emerald-600 text-white text-[13px] px-3 py-1">Filtrer</button>
            </form>
        </x-slot>
    </x-page-header>

    @if(!$referential)
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-slate-600 text-sm">Sélectionnez un référentiel pour visualiser l'historique.</div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Code</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Libellé</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Valeur</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Effet du</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">au</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Statut</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Motif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($versions as $v)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ $v->code }}</td>
                        <td class="px-4 py-2 text-[12px] text-slate-700">{{ $v->label }}</td>
                        <td class="px-4 py-2 text-[12px] text-slate-600">{{ is_array($v->value_json) ? json_encode($v->value_json) : $v->value_json }}</td>
                        <td class="px-4 py-2 text-[12px] text-slate-500">{{ $v->effective_from?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2 text-[12px] text-slate-500">{{ $v->effective_to?->format('d/m/Y') ?: '∞' }}</td>
                        <td class="px-4 py-2 text-[12px]">
                            @switch($v->status)
                                @case('active') <span class="text-emerald-600 font-medium">En vigueur</span> @break
                                @case('scheduled') <span class="text-amber-600 font-medium">Programmée</span> @break
                                @case('expired') <span class="text-slate-500">Échue</span> @break
                                @case('inactive') <span class="text-rose-500">Inactive</span> @break
                                @default <span class="text-slate-500">{{ $v->status }}</span>
                            @endswitch
                        </td>
                        <td class="px-4 py-2 text-[11px] text-slate-500 max-w-[300px] truncate">{{ $v->motif }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
