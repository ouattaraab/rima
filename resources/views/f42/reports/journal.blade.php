@extends('layouts.app')

@section('title', 'F42 - Journal')
@section('header', 'Journal des modifications')

@section('content')
<div>
    <x-page-header title="§État 5 — Journal des modifications"
                   :description="$versions->total() . ' événement(s)'">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <input type="date" name="from" value="{{ $from }}" class="rounded-lg border-slate-200 text-[12px]">
                <input type="date" name="to" value="{{ $to }}" class="rounded-lg border-slate-200 text-[12px]">
                <select name="referential_code" class="rounded-lg border-slate-200 text-[12px]">
                    <option value="">— Référentiel —</option>
                    @foreach($referentials as $r)
                        <option value="{{ $r->code }}" @selected($referentialCode===$r->code)>{{ $r->code }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-full bg-emerald-600 text-white text-[12px] px-3 py-1">Filtrer</button>
                <a href="{{ route('f42.reports.journal', array_merge(request()->all(), ['export' => 'csv'])) }}"
                   class="rounded-full border border-slate-200 text-[12px] px-3 py-1 text-slate-700 hover:bg-slate-50">Export CSV</a>
            </form>
        </x-slot>
    </x-page-header>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50/50">
                <tr>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Date</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Action</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Référentiel</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Valeur</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Auteur</th>
                    <th class="px-4 py-2 text-left text-[11px] font-medium text-slate-400 uppercase">Motif</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($versions as $v)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 text-[12px] text-slate-500 whitespace-nowrap">{{ $v->changed_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2 text-[12px] font-medium">
                        @switch($v->change_type)
                            @case('create') <span class="text-emerald-600">Création</span> @break
                            @case('update') <span class="text-indigo-600">Modif.</span> @break
                            @case('deactivate') <span class="text-rose-500">Inactiv.</span> @break
                            @default <span class="text-slate-500">{{ $v->change_type }}</span>
                        @endswitch
                    </td>
                    <td class="px-4 py-2 text-[12px] text-slate-700">{{ optional(optional($v->referentialValue)->referential)->code }}</td>
                    <td class="px-4 py-2 font-mono text-[12px] text-slate-900">{{ optional($v->referentialValue)->code }}</td>
                    <td class="px-4 py-2 text-[12px] text-slate-500">{{ optional($v->changer)->username ?? '—' }}</td>
                    <td class="px-4 py-2 text-[11px] text-slate-500 max-w-[400px] truncate">{{ $v->motif }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-[13px] text-slate-400">Aucun événement.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $versions->links() }}</div>
</div>
@endsection
