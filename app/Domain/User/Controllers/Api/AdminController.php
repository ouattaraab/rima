<?php

namespace App\Domain\User\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Domain\User\Requests\StoreUserRequest;
use App\Domain\User\Requests\UpdateUserRequest;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\User\Models\Permission;
use App\Domain\User\Models\Role;
use App\Domain\User\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $query = User::query();

        if ($request->has('role')) $query->where('role', $request->role);
        if ($request->has('organization')) $query->where('organization', $request->organization);
        if ($request->has('is_active')) $query->where('is_active', $request->boolean('is_active'));

        $users = $query->orderBy('created_at', 'desc')->paginate($request->get('limit', 50));

        return response()->json([
            'success' => true,
            'data' => $users->map(fn($u) => [
                'id' => $u->id,
                'username' => $u->username,
                'email' => $u->email,
                'first_name' => $u->first_name,
                'last_name' => $u->last_name,
                'role' => $u->role,
                'organization' => $u->organization,
                'region' => $u->region,
                'is_active' => $u->is_active,
                'last_login_at' => $u->last_login_at,
                'created_at' => $u->created_at,
            ]),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'total_pages' => $users->lastPage(),
                'total_items' => $users->total(),
            ],
        ]);
    }

    public function storeUser(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        // Sync Spatie role
        if ($request->role) {
            $user->syncRoles([$request->role]);
        }

        // Sync direct permissions (if provided)
        if ($request->has('direct_permissions')) {
            $user->syncPermissions($request->direct_permissions ?? []);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values(),
                'direct_permissions' => $user->getDirectPermissions()->pluck('name')->values(),
                'organization' => $user->organization,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'region' => $user->region,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
            ],
            'message' => 'Utilisateur cree avec succes',
        ], 201);
    }

    public function updateUser(UpdateUserRequest $request, string $user): JsonResponse
    {
        $u = User::findOrFail($user);
        $u->update($request->validated());

        // Sync Spatie role if changed
        if ($request->has('role')) {
            $u->syncRoles([$request->role]);
        }

        // Sync direct permissions (if provided)
        if ($request->has('direct_permissions')) {
            $u->syncPermissions($request->direct_permissions ?? []);
        }

        $u->refresh();

        return response()->json([
            'success' => true,
            'data' => [
                ...$u->toArray(),
                'roles' => $u->getRoleNames(),
                'permissions' => $u->getAllPermissions()->pluck('name')->values(),
                'direct_permissions' => $u->getDirectPermissions()->pluck('name')->values(),
            ],
            'message' => 'Utilisateur mis a jour avec succes',
        ]);
    }

    /**
     * List all roles with their permissions.
     */
    public function roles(): JsonResponse
    {
        $roles = Role::with('permissions')->orderBy('name')->get();
        // Count users per role manually since Spatie uses morph relationship
        $roles->each(function ($role) {
            $role->setAttribute('users_count', User::role($role->name)->count());
        });

        return response()->json([
            'success' => true,
            'data' => $roles->map(fn($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'users_count' => $r->users_count,
                'permissions' => $r->permissions->pluck('name')->values(),
            ]),
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $query = AuditLog::with('user');

        if ($request->has('user_id')) $query->where('user_id', $request->user_id);
        if ($request->has('action')) $query->where('action', $request->action);
        if ($request->has('entity_type')) $query->where('entity_type', $request->entity_type);
        if ($request->has('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->has('date_to')) $query->whereDate('created_at', '<=', $request->date_to);

        $limit = min((int) $request->get('limit', 50), 100);
        $logs = $query->orderByDesc('created_at')->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => $logs->map(fn($l) => [
                'id' => $l->id,
                'user' => $l->user ? [
                    'id' => $l->user->id,
                    'username' => $l->user->username,
                ] : null,
                'action' => $l->action,
                'entity_type' => $l->entity_type,
                'entity_id' => $l->entity_id,
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at,
            ]),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'total_pages' => $logs->lastPage(),
                'total_items' => $logs->total(),
                'items_per_page' => $logs->perPage(),
            ],
        ]);
    }
}
