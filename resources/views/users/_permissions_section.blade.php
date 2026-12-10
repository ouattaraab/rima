{{-- User permissions section --}}
{{-- Variables: $rolePermissionsMap, $allPermissionsByDomain, $domainLabels, $futureDomains --}}
{{-- Optional: $userDirectPermissions (for edit), $selectedRole (for edit) --}}

@php
    // Libellés français des permissions (la clé technique reste la valeur envoyée).
    $actionsLibelles = ['view' => 'Consulter', 'create' => 'Créer', 'update' => 'Modifier', 'delete' => 'Supprimer', 'import' => 'Importer', 'export' => 'Exporter', 'manage' => 'Gérer', 'validate' => 'Valider'];
    $permLibelles = [];
    foreach ($allPermissionsByDomain as $liste) {
        foreach ($liste as $perm) {
            $action = explode('.', $perm, 2)[1] ?? $perm;
            $permLibelles[$perm] = $actionsLibelles[$action] ?? ucfirst(str_replace(['.', '_'], ' ', $action));
        }
    }
@endphp

<script>
    window.__permLibelles = {!! json_encode($permLibelles) !!};
    window.__rolePermsMap = {!! json_encode($rolePermissionsMap) !!};
    window.__allPermsByDomain = {!! json_encode($allPermissionsByDomain) !!};
    window.__domainLabels = {!! json_encode($domainLabels) !!};
    window.__futureDomains = {!! json_encode($futureDomains) !!};
    window.__userDirectPerms = {!! json_encode(old('direct_permissions', $userDirectPermissions ?? [])) !!};
</script>

<div x-data="{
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

    <x-card title="Permissions" description="Droits du rôle et droits supplémentaires individuels.">
    <div class="space-y-4">

        {{-- Hidden inputs for direct permissions --}}
        <template x-for="perm in directPerms" :key="'dp_'+perm">
            <input type="hidden" name="direct_permissions[]" :value="perm">
        </template>

        {{-- No role selected --}}
        <div x-show="!selectedRole" class="text-[12px] text-slate-400 italic py-2">
            Sélectionnez un rôle pour voir ses permissions.
        </div>

        {{-- Role permissions (read-only badges) --}}
        <div x-show="selectedRole">
            <p class="text-micro font-semibold text-slate-500 mb-2">
                Permissions du rôle
                <span class="normal-case">(<span x-text="rolePerms.length"></span>)</span>
            </p>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="perm in rolePerms" :key="perm">
                    <span class="rounded-full inline-flex items-center bg-white text-slate-700 text-[11px] font-medium px-2.5 py-1" :title="perm" x-text="(window.__domainLabels[perm.split('.')[0]] || perm.split('.')[0]) + ' : ' + (window.__permLibelles[perm] || perm)"></span>
                </template>
            </div>
            <p x-show="rolePerms.length === 0" class="text-[12px] text-slate-400 italic">Aucune permission pour ce rôle.</p>
        </div>

        {{-- Extra permissions: 2-panel like roles page --}}
        <div x-show="selectedRole">
            <div class="flex items-center justify-between mb-3">
                <p class="text-micro font-semibold text-slate-500">
                    Permissions supplémentaires
                    <span x-show="directPerms.length > 0" class="normal-case text-[#2DB56B] font-bold" x-text="'(' + directPerms.length + ')'"></span>
                </p>
                <button type="button" x-on:click="showExtra = !showExtra; if(showExtra && !extraDomain) { const keys = Object.keys(extraPerms); if(keys.length) extraDomain = keys[0]; }" class="rounded-full bg-white border border-slate-300 px-3 h-8 text-[12px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer" x-text="showExtra ? 'Masquer' : 'Afficher'"></button>
            </div>

            <div x-show="showExtra" x-cloak>
                <div class="flex flex-col sm:flex-row gap-3" x-show="Object.keys(extraPerms).length > 0">

                    {{-- Left: modules --}}
                    <div class="sm:w-52 shrink-0 space-y-1 max-h-[320px] overflow-y-auto">
                        <template x-for="[domain, perms] of Object.entries(extraPerms)" :key="'ed_'+domain">
                            <button type="button"
                                x-on:click="extraDomain = domain"
                                :class="extraDomain === domain ? 'bg-white text-[#009845] font-semibold' : 'text-slate-600 hover:bg-white'"
                                class="w-full text-left rounded-md px-3 py-2 text-[12px] flex items-center justify-between gap-2 cursor-pointer">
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
                    <div class="flex-1 rounded-md bg-white p-3 max-h-[320px] overflow-y-auto">
                        <div x-show="extraDomain">
                            <p class="text-[12px] font-semibold text-slate-700 mb-3 pb-2 border-b border-slate-100" x-text="window.__domainLabels[extraDomain] || extraDomain"></p>
                            <div class="space-y-0.5">
                                <template x-for="perm in extraDomainPerms" :key="'ep2_'+perm">
                                    <label class="flex items-center gap-2.5 py-1.5 px-2 hover:bg-slate-50 cursor-pointer transition-colors">
                                        <input type="checkbox"
                                            class="h-4 w-4 accent-[#2DB56B]"
                                            :checked="hasDirectPerm(perm)"
                                            x-on:change="toggleDirectPerm(perm)">
                                        <span class="text-[12px] text-slate-600" :title="perm" x-text="window.__permLibelles[perm] || perm"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <p x-show="Object.keys(extraPerms).length === 0" class="text-[12px] text-slate-400 italic py-2">Ce rôle possède déjà toutes les permissions.</p>
            </div>
        </div>

    </div>
    </x-card>
</div>
