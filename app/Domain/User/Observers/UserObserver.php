<?php

namespace App\Domain\User\Observers;

use App\Domain\User\Models\Role;
use App\Domain\User\Models\User;

class UserObserver
{
    /**
     * When a user is created, assign the Spatie role matching the role column.
     */
    public function created(User $user): void
    {
        if ($user->role && Role::where('name', $user->role)->exists()) {
            if (!$user->hasRole($user->role)) {
                $user->assignRole($user->role);
            }
        }
    }

    /**
     * When the role column changes, sync the Spatie role.
     */
    public function updated(User $user): void
    {
        if ($user->isDirty('role') && $user->role) {
            if (Role::where('name', $user->role)->exists()) {
                $user->syncRoles([$user->role]);
            }
        }
    }
}
