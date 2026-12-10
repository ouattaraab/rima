@extends('layouts.app')

@section('title', 'Rôles & Permissions')
@section('header', 'Rôles & Permissions')

@section('content')
<div>
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Rôles & Permissions</h2>
            <p class="text-[13px] text-slate-400 mt-0.5">{{ $roles->count() }} rôle(s) configuré(s)</p>
        </div>
        <a href="{{ route('roles.create') }}" class="inline-flex items-center gap-2 rounded-full bg-[#2DB56B] hover:bg-[#2AAE64] text-white text-[13px] font-medium px-5 h-10 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Nouveau rôle
        </a>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead>
                <tr class="border-b border-slate-200">
                    <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Rôle</th>
                    <th class="text-center px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Permissions</th>
                    <th class="text-center px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Utilisateurs</th>
                    <th class="text-center px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Type</th>
                    <th class="text-right px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($roles as $role)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-5 py-3.5">
                        <p class="font-medium text-slate-900">{{ $role->name }}</p>
                    </td>
                    <td class="px-5 py-3.5 text-center border-l border-slate-100">
                        <span class="text-slate-600">{{ $role->permissions_count }}</span>
                    </td>
                    <td class="px-5 py-3.5 text-center border-l border-slate-100">
                        <span class="text-slate-600">{{ $role->users_count }}</span>
                    </td>
                    <td class="px-5 py-3.5 text-center border-l border-slate-100">
                        @if($role->is_system)
                            <span class="text-[11px] text-amber-600 font-medium">Système</span>
                        @else
                            <span class="text-[11px] text-slate-400">Personnalisé</span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 text-right border-l border-slate-100">
                        <a href="{{ route('roles.edit', $role->id) }}" class="text-slate-900 underline decoration-slate-300 hover:decoration-slate-900 transition-colors">Modifier</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-5 py-12 text-center text-slate-400">Aucun rôle configuré.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
