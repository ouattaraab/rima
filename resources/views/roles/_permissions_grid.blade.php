{{-- Permissions selector: modules list on left, permissions on right --}}
{{-- Variables: $permissionsByDomain, $domains, $futureDomains, $selectedPermissions --}}

@php
    $actionsLibelles = ['view' => 'Consulter', 'create' => 'Créer', 'update' => 'Modifier', 'delete' => 'Supprimer', 'import' => 'Importer', 'export' => 'Exporter', 'manage' => 'Gérer', 'validate' => 'Valider'];
@endphp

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
    <div class="mb-3">
        <p class="text-[12px] text-slate-500"><span class="font-semibold text-slate-900" x-text="selected.length"></span> permission(s) sélectionnée(s)</p>
    </div>

    {{-- Two-panel layout --}}
    <div class="flex flex-col sm:flex-row gap-3">

        {{-- Left: Modules list --}}
        <div class="sm:w-56 shrink-0 space-y-1 max-h-[420px] overflow-y-auto">
            @foreach($domains as $domainKey => $domainLabel)
                @if(isset($permissionsByDomain[$domainKey]))
                <button type="button"
                    @click="activeDomain = '{{ $domainKey }}'"
                    :class="activeDomain === '{{ $domainKey }}' ? 'bg-white text-[#009845] font-semibold' : 'text-slate-600 hover:bg-white'"
                    class="w-full text-left rounded-md px-3 py-2 text-[13px] flex items-center justify-between gap-2 cursor-pointer">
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
        <div class="flex-1 rounded-md bg-white p-3 max-h-[420px] overflow-y-auto">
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
                                class="h-4 w-4 accent-[#2DB56B]"
                                :checked="allSelected({{ \Illuminate\Support\Js::from(json_decode($permsJson, true)) }})"
                                :indeterminate="someSelected({{ \Illuminate\Support\Js::from(json_decode($permsJson, true)) }})"
                                @change="toggleAll({{ \Illuminate\Support\Js::from(json_decode($permsJson, true)) }})">
                            Tout
                        </label>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-3">
                        @foreach($perms as $perm)
                        @php $action = explode('.', $perm, 2)[1] ?? $perm; $permLabel = $actionsLibelles[$action] ?? ucfirst(str_replace(['.', '_'], ' ', $action)); @endphp
                        <label title="{{ $perm }}" class="flex items-center gap-3 py-1.5 px-2 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox"
                                class="h-4 w-4 accent-[#2DB56B]"
                                :checked="selected.includes('{{ $perm }}')"
                                @change="toggle('{{ $perm }}')">
                            <div>
                                <span class="text-[13px] text-slate-700">{{ $permLabel }}</span>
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
