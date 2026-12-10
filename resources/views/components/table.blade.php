@props([])

{{-- Utilisation :
<x-table>
    <thead><tr><th>Colonne</th></tr></thead>
    <tbody><tr><td>Valeur</td></tr></tbody>
    <x-slot name="footer">Pagination…</x-slot>
</x-table>
--}}

<div {{ $attributes->only('class')->merge(['class' => 'prima-card overflow-hidden']) }}>
    <div class="relative overflow-x-auto">
        <table class="prima-table min-w-full text-[13px]">
            {{ $slot }}
        </table>
    </div>

    @if(isset($footer))
    <div class="px-5 py-3 border-t-2 border-white flex items-center justify-between gap-3">
        {{ $footer }}
    </div>
    @endif
</div>
