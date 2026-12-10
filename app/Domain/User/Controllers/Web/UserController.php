<?php
namespace App\Domain\User\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\User\Controllers\Web\RoleController;
use App\Domain\User\Models\Role;
use App\Domain\User\Models\User;
use App\Domain\Notification\Models\Notification;
use App\Domain\User\Exports\UsersExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('username', 'like', "%{$s}%")
                  ->orWhere('first_name', 'like', "%{$s}%")
                  ->orWhere('last_name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }
        if ($request->filled('role')) $query->where('role', $request->role);
        if ($request->filled('organization')) $query->where('organization', $request->organization);

        $users = $query->orderBy('username')->paginate(20)->withQueryString();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::orderBy('name')->get();
        $rolePermissionsMap = RoleController::getRolePermissionsMap();
        $allPermissionsByDomain = RoleController::getAllPermissionsByDomain();
        $domainLabels = RoleController::getDomainLabels();
        $futureDomains = RoleController::getFutureDomains();

        return view('users.create', compact(
            'roles', 'rolePermissionsMap', 'allPermissionsByDomain', 'domainLabels', 'futureDomains'
        ));
    }

    public function store(Request $request)
    {
        $roleNames = Role::pluck('name')->implode(',');

        $request->validate([
            'username' => 'required|string|max:50|unique:users',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'role' => "required|in:{$roleNames}",
            'organization' => 'required|in:CIDEC,SODECI',
            'phone' => 'nullable|string|max:20',
            'region' => 'required|string|max:50',
            'direct_permissions' => 'nullable|array',
            'direct_permissions.*' => 'string|exists:permissions,name',
        ], [
            'password.min' => 'Le mot de passe doit contenir au moins 8 caracteres.',
        ]);

        $user = User::create([
            ...$request->except(['password', 'direct_permissions']),
            'password' => Hash::make($request->password),
        ]);

        // Sync Spatie role and direct permissions
        $user->syncRoles([$request->role]);
        if ($request->has('direct_permissions')) {
            $user->syncPermissions($request->direct_permissions);
        }

        return redirect()->route('users.index')->with('success', 'Utilisateur cree avec succes.');
    }

    public function edit(string $id)
    {
        $user = User::findOrFail($id);
        $roles = Role::orderBy('name')->get();
        $rolePermissionsMap = RoleController::getRolePermissionsMap();
        $allPermissionsByDomain = RoleController::getAllPermissionsByDomain();
        $domainLabels = RoleController::getDomainLabels();
        $futureDomains = RoleController::getFutureDomains();
        $userDirectPermissions = $user->getDirectPermissions()->pluck('name')->toArray();

        return view('users.edit', compact(
            'user', 'roles', 'rolePermissionsMap', 'allPermissionsByDomain',
            'domainLabels', 'futureDomains', 'userDirectPermissions'
        ));
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        $roleNames = Role::pluck('name')->implode(',');

        $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($user->id)],
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'role' => "required|in:{$roleNames}",
            'organization' => 'required|in:CIDEC,SODECI',
            'phone' => 'nullable|string|max:20',
            'region' => 'required|string|max:50',
            'is_active' => 'boolean',
            'password' => 'sometimes|nullable|string|min:8',
            'direct_permissions' => 'nullable|array',
            'direct_permissions.*' => 'string|exists:permissions,name',
        ], [
            'password.min' => 'Le mot de passe doit contenir au moins 8 caracteres.',
        ]);

        $data = $request->except(['password', 'direct_permissions']);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->filled('password')) $data['password'] = Hash::make($request->password);

        $user->update($data);

        // Sync Spatie role and direct permissions
        $user->syncRoles([$request->role]);
        $user->syncPermissions($request->direct_permissions ?? []);

        return redirect()->route('users.index')->with('success', 'Utilisateur mis a jour.');
    }

    public function unlock(string $id)
    {
        $user = User::findOrFail($id);
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        return redirect()->route('users.index')->with('success', "Compte de {$user->full_name} debloque avec succes.");
    }

    /**
     * Export users list to Excel with current filters applied (US-018).
     */
    public function export(Request $request)
    {
        $filters = $request->only(['search', 'role', 'organization']);
        $filename = 'PRIMA_UTILISATEURS_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new UsersExport($filters), $filename);
    }
}
