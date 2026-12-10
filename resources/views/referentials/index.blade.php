@extends('layouts.app')

@section('title', 'Donnees de reference')
@section('header', 'Donnees de reference')

@section('content')
<div>
    {{-- Header --}}
    <div class="mb-8">
        <h2 class="text-base font-semibold text-slate-900">Donnees de reference</h2>
        <p class="text-[13px] text-slate-400 mt-0.5">{{ $totalItems }} enregistrements au total</p>
    </div>

    {{-- Diagram: Vehicule au centre, referentiels autour --}}
    <div class="space-y-8">

        {{-- Section: Identification vehicule --}}
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3 px-1">Identification vehicule</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($referentials as $ref)
                    @if(in_array($ref['route'], ['referentials.brands', 'referentials.models', 'referentials.vehicle-types', 'referentials.vehicle-categories', 'referentials.colors']))
                    <a href="{{ route($ref['route']) }}" class="group flex items-center gap-3 px-4 py-3 hover:border-[#2DB56B] hover:bg-[#ECFDF5]/30 transition-all">
                        <span class="text-[22px] font-bold text-[#2DB56B] w-10 text-right">{{ $ref['count'] }}</span>
                        <div class="border-l border-slate-200 pl-3">
                            <p class="text-[13px] font-semibold text-slate-900 group-hover:text-[#2DB56B] transition-colors">{{ $ref['name'] }}</p>
                            <p class="text-[11px] text-slate-400">{{ $ref['description'] }}</p>
                        </div>
                    </a>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Section: Technique & usage --}}
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3 px-1">Technique & usage</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($referentials as $ref)
                    @if(in_array($ref['route'], ['referentials.fuel-types', 'referentials.transmissions', 'referentials.vehicle-statuses']))
                    <a href="{{ route($ref['route']) }}" class="group flex items-center gap-3 px-4 py-3 hover:border-[#2DB56B] hover:bg-[#ECFDF5]/30 transition-all">
                        <span class="text-[22px] font-bold text-blue-600 w-10 text-right">{{ $ref['count'] }}</span>
                        <div class="border-l border-slate-200 pl-3">
                            <p class="text-[13px] font-semibold text-slate-900 group-hover:text-blue-600 transition-colors">{{ $ref['name'] }}</p>
                            <p class="text-[11px] text-slate-400">{{ $ref['description'] }}</p>
                        </div>
                    </a>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Section: Organisation --}}
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3 px-1">Organisation & structure</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($referentials as $ref)
                    @if(in_array($ref['route'], ['referentials.structures']))
                    <a href="{{ route($ref['route']) }}" class="group flex items-center gap-3 px-4 py-3 hover:border-[#2DB56B] hover:bg-[#ECFDF5]/30 transition-all">
                        <span class="text-[22px] font-bold text-amber-600 w-10 text-right">{{ $ref['count'] }}</span>
                        <div class="border-l border-slate-200 pl-3">
                            <p class="text-[13px] font-semibold text-slate-900 group-hover:text-amber-600 transition-colors">{{ $ref['name'] }}</p>
                            <p class="text-[11px] text-slate-400">{{ $ref['description'] }}</p>
                        </div>
                    </a>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Section: Finance & contrats --}}
        <div>
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-3 px-1">Finance & contrats</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($referentials as $ref)
                    @if(in_array($ref['route'], ['referentials.insurances', 'referentials.contract-types', 'referentials.banks']))
                    <a href="{{ route($ref['route']) }}" class="group flex items-center gap-3 px-4 py-3 hover:border-[#2DB56B] hover:bg-[#ECFDF5]/30 transition-all">
                        <span class="text-[22px] font-bold text-purple-600 w-10 text-right">{{ $ref['count'] }}</span>
                        <div class="border-l border-slate-200 pl-3">
                            <p class="text-[13px] font-semibold text-slate-900 group-hover:text-purple-600 transition-colors">{{ $ref['name'] }}</p>
                            <p class="text-[11px] text-slate-400">{{ $ref['description'] }}</p>
                        </div>
                    </a>
                    @endif
                @endforeach
            </div>
        </div>

    </div>
</div>
@endsection
