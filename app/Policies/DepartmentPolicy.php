<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

/**
 * Who may manage departments (spec §4: administrators manage; supervisors
 * view their own). Admin override is handled by Gate::before in
 * AppServiceProvider, so these methods only encode the non-admin rules.
 */
class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('gestionar-departamentos')
            || $user->supervisedDepartments()->exists();
    }

    public function view(User $user, Department $department): bool
    {
        return $user->can('gestionar-departamentos')
            || $department->supervisor_id === $user->id
            || $user->departments()->whereKey($department->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('gestionar-departamentos');
    }

    public function update(User $user, Department $department): bool
    {
        return $user->can('gestionar-departamentos');
    }

    public function delete(User $user, Department $department): bool
    {
        return $user->can('gestionar-departamentos');
    }
}
