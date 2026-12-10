{{-- Pagination style numéros (même style que Laravel paginator) --}}
<div class="flex items-center justify-between px-5 py-3 border-t border-slate-200">
    <p class="text-[12px] text-slate-500">
        Affichage de <span x-text="((pages['{{ $tabKey }}'] - 1) * perPage) + 1"></span> à <span x-text="Math.min(pages['{{ $tabKey }}'] * perPage, {{ $total }})"></span> sur {{ $total }} résultats
    </p>
    <nav class="flex items-center gap-0.5">
        {{-- Previous --}}
        <button
            x-on:click="if (pages['{{ $tabKey }}'] > 1) pages['{{ $tabKey }}']--"
            :class="pages['{{ $tabKey }}'] <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-500 hover:bg-slate-100'"
            class="inline-flex items-center justify-center w-8 h-8 text-[13px]"
            :disabled="pages['{{ $tabKey }}'] <= 1"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </button>

        {{-- Page numbers --}}
        <template x-for="p in totalPages({{ $total }})" :key="p">
            <button
                x-on:click="pages['{{ $tabKey }}'] = p"
                :class="pages['{{ $tabKey }}'] === p
                    ? 'bg-[#2DB56B] text-white'
                    : 'text-slate-600 hover:bg-slate-100'"
                class="inline-flex items-center justify-center w-8 h-8 text-[13px] font-medium"
                x-text="p"
            ></button>
        </template>

        {{-- Next --}}
        <button
            x-on:click="if (pages['{{ $tabKey }}'] < totalPages({{ $total }})) pages['{{ $tabKey }}']++;"
            :class="pages['{{ $tabKey }}'] >= totalPages({{ $total }}) ? 'text-slate-300 cursor-not-allowed' : 'text-slate-500 hover:bg-slate-100'"
            class="inline-flex items-center justify-center w-8 h-8 text-[13px]"
            :disabled="pages['{{ $tabKey }}'] >= totalPages({{ $total }})"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        </button>
    </nav>
</div>
