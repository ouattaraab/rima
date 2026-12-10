{{-- User permissions section --}}
{{-- Variables: $rolePermissionsMap, $allPermissionsByDomain, $domainLabels, $futureDomains --}}
{{-- Optional: $userDirectPermissions (for edit), $selectedRole (for edit) --}}

<script>
    window.__rolePermsMap = {!! json_encode($rolePermissionsMap) !!};
    window.__allPermsByDomain = {!! json_encode($allPermissionsByDomain) !!};
    window.__domainLabels = {!! json_encode($domainLabels) !!};
    window.__futureDomains = {!! json_encode($futureDomains) !!};
    window.__userDirectPerms = {!! json_encode(old('direct_permissions', $userDirectPermissions ?? [])) !!};
</script>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200"
    x-data="{
        selectedRole: '{{ old('role', $selectedRole ?? '') }}',
        directPerms: [],
        showExtra: {{ !empty($userDirectPermissions ?? []) ? 'true' : 'false' }},
        extraDomain: null,
        init() {
            this.directPerms = [...(window.__userDirectPerms || [])];
        },
        get rolePerms() {
            return window.__rolePermsMap[this.selectedRole] || [];
        },
        get extraPerms() {
            const rp = this.rolePerms;
            const result = {};
            for (const [domain, perms] of Object.entries(window.__allPermsByDomain)) {
                const extras = perms.filter(p => !rp.includes(p));
                if (extras.length) result[domain] = extras;
            }
            return result;
        },
        get extraDomainPerms() {
            if (!this.extraDomain || !this.extraPerms[this.extraDomain]) return [];
            return this.extraPerms[this.extraDomain];
        },
        extraDomainCount(domain) {
            return (this.extraPerms[domain] || []).filter(p => this.directPerms.includes(p)).length;
        },
        hasDirectPerm(perm) {
            return this.directPerms.includes(perm);
        },
        toggleDirectPerm(perm) {
            const idx = this.directPerms.indexOf(perm);
            if (idx > -1) this.directPerms.splice(idx, 1);
            else this.directPerms.push(perm);
        },
        onRoleChange(role) {
            this.selectedRole = role;
            const rp = window.__rolePermsMap[role] || [];
            this.directPerms = this.directPerms.filter(p => !rp.includes(p));
            this.extraDomain = null;
        }
    }"
    x-on:role-changed.window="selectedRole = $event.detail.role">

    <div>
        <p class="text-[13px] font-semibold text-slate-900">Permissions</p>
        <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Permissions du role et permissions supplementaires individuelles.</p>
    </div>

    <div class="lg:col-span-2 space-y-5">

        {{-- Hidden inputs for direct permissions --}}
        <template x-for="perm in directPerms" :key="'dp_'+perm">
            <input type="hidden" name="direct_permissions[]" :value="perm">
        </template>

        {{-- No role selected --}}
        <div x-show="!selectedRole" class="text-[12px] text-slate-400 italic py-2">
            Selectionnez un role pour voir ses permissions.
        </div>

        {{-- Role permissions (read-only badges) --}}
        <div x-show="selectedRole">
            <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-2">
                Permissions du role
                <span class="normal-case text-slate-300">(<span x-text="rolePerms.length"></span>)</span>
            </p>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="perm in rolePerms" :key="perm">
                    <span class="rounded-full inline-flex items-center bg-green-50 text-green-700 text-[11px] font-medium px-2.5 py-1" x-text="perm"></span>
                </template>
            </div>
            <p x-show="rolePerms.length === 0" class="text-[12px] text-slate-400 italic">Aucune permission pour ce role.</p>
        </div>

        {{-- Extra permissions: 2-panel like roles page --}}
        <div x-show="selectedRole">
            <div class="flex items-center justify-between mb-3">
                <p class="text-[11px] font-medium text-blue-600 uppercase tracking-wide">
                    Permissions supplementaires
                    <span x-show="directPerms.length > 0" class="normal-case text-[#2DB56B] font-bold" x-text="'(' + directPerms.length + ')'"></span>
                </p>
                <button type="button" x-on:click="showExtra = !showExtra; if(showExtra && !extraDomain) { const keys = Object.keys(extraPerms); if(keys.length) extraDomain = keys[0]; }" class="text-[12px] text-blue-600 hover:text-blue-800 font-medium transition-colors" x-text="showExtra ? 'Masquer' : 'Afficher'"></button>
            </div>

            <div x-show="showExtra" x-collapse>
                <div class="flex gap-0" style="min-height: 280px;" x-show="Object.keys(extraPerms).length > 0">

                    {{-- Left: modules --}}
                    <div class="w-48 shrink-0 border-r border-slate-200 bg-slate-50/50 overflow-y-auto">
                        <template x-for="[domain, perms] of Object.entries(extraPerms)" :key="'ed_'+domain">
                            <button type="button"
                                x-on:click="extraDomain = domain"
                                :class="extraDomain === domain ? 'bg-white text-slate-900 border-l-2 border-l-[#2DB56B]' : 'text-slate-500 hover:text-slate-700 hover:bg-white/50 border-l-2 border-l-transparent'"
                                class="w-full text-left px-3 py-2 text-[12px] font-medium transition-all flex items-center justify-between">
                                <span class="flex items-center gap-1.5">
                                    <span x-text="window.__domainLabels[domain] || domain"></span>
                                    <span x-show="window.__futureDomains.includes(domain)" class="text-[8px] text-amber-500 font-semibold uppercase">futur</span>
                                </span>
                                <span x-show="extraDomainCount(domain) > 0"
                                    class="rounded-full text-[10px] font-bold text-[#2DB56B] bg-emerald-50 px-1.5 py-0.5"
                                    x-text="extraDomainCount(domain)"></span>
                            </button>
                        </template>
                    </div>

                    {{-- Right: permissions --}}
                    <div class="flex-1 p-3 overflow-y-auto">
                        <div x-show="extraDomain">
                            <p class="text-[12px] font-semibold text-slate-700 mb-3 pb-2 border-b border-slate-100" x-text="window.__domainLabels[extraDomain] || extraDomain"></p>
                            <div class="space-y-0.5">
                                <template x-for="perm in extraDomainPerms" :key="'ep2_'+perm">
                                    <label class="flex items-center gap-2.5 py-1.5 px-2 hover:bg-slate-50 cursor-pointer transition-colors">
                                        <input type="checkbox"
                                            class="h-3.5 w-3.5 border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B] focus:ring-offset-0"
                                            :checked="hasDirectPerm(perm)"
                                            x-on:change="toggleDirectPerm(perm)">
                                        <span class="text-[12px] text-slate-600" x-text="perm"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <p x-show="Object.keys(extraPerms).length === 0" class="text-[12px] text-slate-400 italic py-2">Ce role possede deja toutes les permissions.</p>
            </div>
        </div>

    </div>
</div>
