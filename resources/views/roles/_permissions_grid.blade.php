{{-- Permissions selector: modules list on left, permissions on right --}}
{{-- Variables: $permissionsByDomain, $domains, $futureDomains, $selectedPermissions --}}

<script>
    window.__permsByDomain = {!! json_encode($permissionsByDomain) !!};
    window.__selectedPerms = {!! json_encode($selectedPermissions ?? []) !!};
</script>

<div x-data="{
    selected: [],
    activeDomain: '{{ array_key_first($permissionsByDomain) }}',
    init() {
        this.selected = [...(window.__selectedPerms || [])];
    },
    toggle(perm) {
        const idx = this.selected.indexOf(perm);
        if (idx > -1) this.selected.splice(idx, 1);
        else this.selected.push(perm);
    },
    toggleAll(perms) {
        const allSelected = perms.every(p => this.selected.includes(p));
        if (allSelected) {
            perms.forEach(p => { const i = this.selected.indexOf(p); if (i > -1) this.selected.splice(i, 1); });
        } else {
            perms.forEach(p => { if (!this.selected.includes(p)) this.selected.push(p); });
        }
    },
    allSelected(perms) { return perms.length > 0 && perms.every(p => this.selected.includes(p)); },
    someSelected(perms) { return perms.some(p => this.selected.includes(p)) && !this.allSelected(perms); },
    domainCount(domain) { return (window.__permsByDomain[domain] || []).filter(p => this.selected.includes(p)).length; }
}">
    {{-- Hidden inputs --}}
    <template x-for="perm in selected" :key="perm">
        <input type="hidden" name="permissions[]" :value="perm">
    </template>

    {{-- Counter --}}
    <div class="mb-4">
        <p class="text-[12px] text-slate-500"><span class="font-semibold text-slate-900" x-text="selected.length"></span> permission(s) selectionnee(s)</p>
    </div>

    {{-- Two-panel layout --}}
    <div class="flex gap-0" style="min-height: 380px;">

        {{-- Left: Modules list --}}
        <div class="w-56 shrink-0 border-r border-slate-200 bg-slate-50/50 overflow-y-auto">
            @foreach($domains as $domainKey => $domainLabel)
                @if(isset($permissionsByDomain[$domainKey]))
                <button type="button"
                    @click="activeDomain = '{{ $domainKey }}'"
                    :class="activeDomain === '{{ $domainKey }}' ? 'bg-white text-slate-900 border-l-2 border-l-[#2DB56B]' : 'text-slate-500 hover:text-slate-700 hover:bg-white/50 border-l-2 border-l-transparent'"
                    class="w-full text-left px-3 py-2.5 text-[13px] font-medium transition-all flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        {{ $domainLabel }}
                        @if(in_array($domainKey, $futureDomains))
                            <span class="text-[9px] text-amber-500 font-semibold uppercase">futur</span>
                        @endif
                    </span>
                    <span x-show="domainCount('{{ $domainKey }}') > 0"
                        class="rounded-full text-[10px] font-bold text-[#2DB56B] bg-emerald-50 px-1.5 py-0.5"
                        x-text="domainCount('{{ $domainKey }}')"></span>
                </button>
                @endif
            @endforeach
        </div>

        {{-- Right: Permissions for active domain --}}
        <div class="flex-1 p-4 overflow-y-auto">
            @foreach($domains as $domainKey => $domainLabel)
                @if(isset($permissionsByDomain[$domainKey]))
                @php $perms = $permissionsByDomain[$domainKey]; $permsJson = json_encode($perms); @endphp
                <div x-show="activeDomain === '{{ $domainKey }}'" x-cloak>
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <p class="text-[13px] font-semibold text-slate-900">{{ $domainLabel }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ count($perms) }} permission(s)</p>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer text-[12px] text-slate-500 hover:text-slate-700">
                            <input type="checkbox"
                                class="h-3.5 w-3.5 border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B] focus:ring-offset-0"
                                :checked="allSelected({!! $permsJson !!})"
                                :indeterminate="someSelected({!! $permsJson !!})"
                                @change="toggleAll({!! $permsJson !!})">
                            Tout
                        </label>
                    </div>
                    <div class="space-y-1">
                        @foreach($perms as $perm)
                        @php $permLabel = explode('.', $perm, 2)[1] ?? $perm; @endphp
                        <label class="flex items-center gap-3 py-2 px-2 hover:bg-slate-50 cursor-pointer transition-colors">
                            <input type="checkbox"
                                class="h-4 w-4 border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B] focus:ring-offset-0"
                                :checked="selected.includes('{{ $perm }}')"
                                @change="toggle('{{ $perm }}')">
                            <div>
                                <span class="text-[13px] text-slate-700">{{ $permLabel }}</span>
                                <span class="text-[11px] text-slate-300 ml-1">({{ $perm }})</span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
</div>
