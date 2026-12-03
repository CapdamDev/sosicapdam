<?php

namespace App\Policies;

use App\Models\User;

/**
 * Maps Filament's policy abilities onto "<module>.<ability>" permissions.
 * Restore and force delete follow the delete permission.
 */
abstract class ModulePolicy
{
    abstract protected function module(): string;

    protected function allows(User $user, string $ability): bool
    {
        return $user->can("{$this->module()}.{$ability}");
    }

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, mixed $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, mixed $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, mixed $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'delete');
    }

    public function restore(User $user, mixed $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user, 'delete');
    }

    public function forceDelete(User $user, mixed $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->allows($user, 'delete');
    }
}
