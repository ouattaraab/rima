@props([
    'items' => [],
])

{{-- items = [['label' => '…', 'href' => '…'], ['label' => '…']] --}}

<nav class="flex items-center gap-1.5 text-[13px] truncate" aria-label="Breadcrumb">
    @foreach($items as $i => $item)
        @if($i > 0)
            <x-icon name="arrow-right-01" class="w-3.5 h-3.5 text-slate-300 shrink-0" />
        @endif

        @if(!empty($item['href']) && $i < count($items) - 1)
            <a href="{{ $item['href'] }}" class="text-slate-500 hover:text-[#2DB56B] font-medium transition truncate">{{ $item['label'] }}</a>
        @else
            <span class="text-slate-900 font-semibold truncate">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
