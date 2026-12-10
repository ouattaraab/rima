@props(['structures', 'selected' => []])

@php
    $structuresJson = $structures->map(fn($s) => [
        'c' => $s->code,
        'l' => $s->code . '-' . $s->name . ($s->sigle ? ' (' . $s->sigle . ')' : ''),
        's' => strtolower($s->code . ' ' . ($s->sigle ?? '') . ' ' . $s->name),
    ])->values()->toJson();
@endphp

{{-- Dans un formulaire à envoi automatique, la sélection est appliquée à la fermeture de la liste. --}}
<div x-data="{
    open: false,
    selected: {{ json_encode(is_array($selected) ? array_values($selected) : []) }},
    initial: {{ json_encode(is_array($selected) ? array_values($selected) : []) }},
    search: '',
    items: {{ $structuresJson }},
    get filtered() {
        if (!this.search) return this.items;
        const q = this.search.toLowerCase();
        return this.items.filter(s => s.s.includes(q));
    },
    toggle(code) {
        const i = this.selected.indexOf(code);
        if (i > -1) this.selected.splice(i, 1);
        else this.selected.push(code);
    },
    has(code) { return this.selected.includes(code); },
    clear() { this.selected = []; },
    apply() {
        const form = this.$root.closest('form[data-auto-submit]');
        if (form && JSON.stringify([...this.selected].sort()) !== JSON.stringify([...this.initial].sort())) {
            this.$nextTick(() => form.requestSubmit());
        }
    },
    close() {
        if (!this.open) return;
        this.open = false;
        this.search = '';
        this.apply();
    }
}" class="relative flex-1 min-w-0"
   @click.away="close()"
   @keydown.escape.window="close()">

    {{-- Champs cachés envoyés avec le formulaire --}}
    <template x-for="c in selected" :key="c">
        <input type="hidden" name="structures[]" :value="c">
    </template>

    <div class="relative">
        <input type="text" x-model="search"
               @focus="open = true" @click="open = true"
               :placeholder="selected.length ? selected.length + ' structure(s)' : 'Structure : toutes'"
               aria-label="Structure" class="filter-input w-full pr-8" autocomplete="off">
        <button type="button" x-show="selected.length > 0" x-cloak @click.stop="clear(); if (!open) apply()"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                title="Effacer" aria-label="Effacer la sélection">
            <x-icon name="cancel-01" size="sm" />
        </button>
    </div>

    <div x-show="open" x-transition.opacity.duration.150ms
         class="absolute z-50 mt-1 w-full min-w-[260px] bg-white rounded-md shadow-xl overflow-hidden"
         x-cloak>

        <div x-ref="listbox"
             style="max-height: 240px; overflow-y: scroll; overscroll-behavior: contain;"
             x-on:wheel.stop>
            <template x-for="item in filtered" :key="item.c">
                <label class="flex items-center gap-2 px-3 py-1.5 hover:bg-slate-50 cursor-pointer text-[13px] text-slate-700"
                       :class="{ 'bg-emerald-50/60': has(item.c) }">
                    <input type="checkbox" :checked="has(item.c)" @change="toggle(item.c)"
                           class="w-3.5 h-3.5 text-[#2DB56B] cursor-pointer shrink-0">
                    <span x-text="item.l" class="truncate"></span>
                </label>
            </template>
            <div x-show="filtered.length === 0" class="px-3 py-6 text-center text-[12px] text-slate-400">
                Aucun résultat
            </div>
        </div>

        <div class="flex items-center justify-between px-3 py-1.5 bg-slate-50 text-[11px]">
            <span class="text-slate-500">
                <span x-text="filtered.length"></span> / <span x-text="items.length"></span>
                <span x-show="selected.length" class="text-emerald-600 font-semibold ml-1">&bull; <span x-text="selected.length"></span> sél.</span>
            </span>
            <button type="button" x-show="selected.length > 0" @click.stop="clear()"
                    class="text-slate-500 hover:text-slate-900 underline cursor-pointer">Effacer</button>
        </div>
    </div>
</div>
