<?php

namespace App\Domain\User\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\User\Models\Permission;
use App\Domain\User\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Permission domains for grouping in the UI.
     */
    private const DOMAINS = [
        'referentiel' => 'Référentiels',
        'vehicle' => 'Véhicules',
        'financial' => 'Données financières',
        'media' => 'Médias & Photos',
        'ocr' => 'OCR',
        'dashboard' => 'Tableau de bord',
        'admin' => 'Administration',
        'notification' => 'Notifications',
        'report' => 'Rapports',
        'carburant' => 'Carburant',
        'maintenance' => 'Maintenance',
        'conformite' => 'Conformité',
        'assurances' => 'Assurances & Sinistres',
        'contrats' => 'Contrats',
        'tco' => 'TCO',
        'geo' => 'Géolocalisation',
    ];

    /**
     * Future domains that don't have controllers yet.
     */
    private const FUTURE_DOMAINS = ['assurances', 'contrats', 'tco', 'geo'];

    /**
     * System roles that cannot be deleted (but can be edited).
     */
    private const SYSTEM_ROLES = [
        'admin_sodeci', 'supervisor_sodeci', 'supervisor_cidec',
        'agent_cidec', 'finance_dbcg', 'finance_dfc', 'validateur_sodeci',
    ];

    public function index()
    {
        $roles = Role::withCount('users')
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->map(function ($role) {
                $role->is_system = in_array($role->name, self::SYSTEM_ROLES);
                $role->permissions_count = $role->permissions->count();
                $role->users_count = \App\Domain\User\Models\User::role($role->name)->count();
                return $role;
            });

        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        $permissionsByDomain = $this->getPermissionsByDomain();
        $domains = self::DOMAINS;
        $futureDomains = self::FUTURE_DOMAINS;

        return view('roles.create', compact('permissionsByDomain', 'domains', 'futureDomains'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ], [
            'name.required' => 'Le nom du rôle est obligatoire.',
            'name.unique' => 'Ce nom de rôle existe déjà.',
        ]);

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', "Rôle \"{$role->name}\" créé avec succès.");
    }

    public function edit(string $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $permissionsByDomain = $this->getPermissionsByDomain();
        $domains = self::DOMAINS;
        $futureDomains = self::FUTURE_DOMAINS;
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $isSystem = in_array($role->name, self::SYSTEM_ROLES);

        return view('roles.edit', compact('role', 'permissionsByDomain', 'domains', 'futureDomains', 'rolePermissions', 'isSystem'));
    }

    public function update(Request $request, string $id)
    {
        $role = Role::findOrFail($id);
        $isSystem = in_array($role->name, self::SYSTEM_ROLES);

        $rules = [
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ];

        // System roles can't change name
        if (!$isSystem) {
            $rules['name'] = "required|string|max:50|unique:roles,name,{$role->id}";
        }

        $request->validate($rules, [
            'name.required' => 'Le nom du rôle est obligatoire.',
            'name.unique' => 'Ce nom de rôle existe déjà.',
        ]);

        if (!$isSystem && $request->filled('name')) {
            $role->update(['name' => $request->name]);
        }

        $role->syncPermissions($request->permissions ?? []);

        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "Rôle \"{$role->name}\" mis à jour.");
    }

    /**
     * Get all permissions grouped by domain prefix.
     */
    private function getPermissionsByDomain(): array
    {
        $all = Permission::orderBy('name')->pluck('name');
        $grouped = [];

        foreach ($all as $perm) {
            $parts = explode('.', $perm, 2);
            $domain = $parts[0];
            $grouped[$domain][] = $perm;
        }

        return $grouped;
    }

    /**
     * Helper: get role-permissions map for user forms.
     */
    public static function getRolePermissionsMap(): array
    {
        return Role::with('permissions')->get()->mapWithKeys(fn($r) => [
            $r->name => $r->permissions->pluck('name')->toArray()
        ])->toArray();
    }

    /**
     * Helper: get all permissions grouped by domain.
     */
    public static function getAllPermissionsByDomain(): array
    {
        $all = Permission::orderBy('name')->pluck('name');
        $grouped = [];
        foreach ($all as $perm) {
            $parts = explode('.', $perm, 2);
            $grouped[$parts[0]][] = $perm;
        }
        return $grouped;
    }

    public static function getDomainLabels(): array
    {
        return self::DOMAINS;
    }

    public static function getFutureDomains(): array
    {
        return self::FUTURE_DOMAINS;
    }
}
