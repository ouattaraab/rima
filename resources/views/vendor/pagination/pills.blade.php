@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between flex-wrap gap-3 w-full">
        <p class="text-[12px] text-slate-500">
            Affichage de <span class="font-medium">{{ $paginator->firstItem() }}</span>
            à <span class="font-medium">{{ $paginator->lastItem() }}</span>
            sur <span class="font-medium">{{ $paginator->total() }}</span> résultats
        </p>

        <div class="flex flex-wrap items-center gap-1" aria-label="Pagination">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="@lang('pagination.previous')"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-400 opacity-40 cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-600 hover:bg-slate-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </a>
            @endif

            {{-- Pages --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-[13px] text-slate-400">…</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2 rounded-full text-[13px] font-semibold bg-[#2DB56B] text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}"
                                class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2 rounded-full text-[13px] font-medium text-slate-600 hover:bg-slate-100">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-600 hover:bg-slate-100">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="@lang('pagination.next')"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-full text-slate-400 opacity-40 cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
