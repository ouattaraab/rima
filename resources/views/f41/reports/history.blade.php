@extends('layouts.app')

@section('title', 'F41 - Historique modèle')
@section('header', 'Historique des versions')

@section('content')
<div>
    <x-page-header title="§État 2 — Historique & comparatif modèle"
                   :description="$model ? 'Modèle ' . $model->code . ' · ' . $versions->count() . ' version(s)' : 'Sélectionner un modèle'">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <select name="model_code" onchange="this.form.submit()" class="rounded-lg border-slate-200 text-[13px]">
                    <option value="">— Choisir un modèle —</option>
                    @foreach($allModels as $m)
                        <option value="{{ $m->code }}" @selected($modelCode===$m->code)>{{ $m->code }} ({{ $m->brand }} {{ $m->model }})</option>
                    @endforeach
                </select>
            </form>
        </x-slot>
    </x-page-header>

    @if(!$model)
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-slate-600 text-sm">Sélectionnez un modèle pour visualiser son historique.</div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Date</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Type</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Motif</th>
                        <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Diff (avant → après)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($versions as $v)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-4 py-2 text-[12px] text-slate-500 whitespace-nowrap">{{ $v->changed_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2 text-[12px] font-medium text-slate-700">{{ ucfirst($v->change_type) }}</td>
                        <td class="px-4 py-2 text-[12px] text-slate-500">{{ $v->motif ?: '—' }}</td>
                        <td class="px-4 py-2 text-[11px] text-slate-500">
                            @if($v->diff)
                                <ul class="space-y-1">
                                    @foreach($v->diff as $field => $change)
                                        <li><strong>{{ $field }}</strong> :
                                            <span class="line-through text-rose-500">{{ is_array($change['before']) ? json_encode($change['before']) : ($change['before'] ?? 'null') }}</span>
                                            →
                                            <span class="text-emerald-600">{{ is_array($change['after']) ? json_encode($change['after']) : ($change['after'] ?? 'null') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucun événement historisé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
