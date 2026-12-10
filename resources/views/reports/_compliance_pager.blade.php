{{-- Pagination côté navigateur, placée dans le pied du tableau --}}
<p class="text-[12px] text-slate-500">
    Affichage de <span x-text="((pages['{{ $tabKey }}'] - 1) * perPage) + 1"></span> à <span x-text="Math.min(pages['{{ $tabKey }}'] * perPage, {{ $total }})"></span> sur {{ $total }} résultats
</p>
<nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
    <button type="button"
        x-on:click="if (pages['{{ $tabKey }}'] > 1) pages['{{ $tabKey }}']--"
        :disabled="pages['{{ $tabKey }}'] <= 1"
        aria-label="Page précédente"
        class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-600 hover:bg-white disabled:opacity-40 cursor-pointer">
        <x-icon name="arrow-left-01" size="sm" />
    </button>

    <template x-for="p in totalPages({{ $total }})" :key="p">
        <button type="button"
            x-on:click="pages['{{ $tabKey }}'] = p"
            :class="pages['{{ $tabKey }}'] === p ? 'bg-[#2DB56B] text-white' : 'text-slate-600 hover:bg-white'"
            class="inline-flex items-center justify-center w-8 h-8 rounded-full text-[13px] font-medium cursor-pointer"
            x-text="p"
        ></button>
    </template>

    <button type="button"
        x-on:click="if (pages['{{ $tabKey }}'] < totalPages({{ $total }})) pages['{{ $tabKey }}']++;"
        :disabled="pages['{{ $tabKey }}'] >= totalPages({{ $total }})"
        aria-label="Page suivante"
        class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-600 hover:bg-white disabled:opacity-40 cursor-pointer">
        <x-icon name="arrow-right-01" size="sm" />
    </button>
</nav>
