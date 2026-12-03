<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Permissions;

class RolePolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'roles';
    }

    /** The super admin role is the safety net: it cannot be edited or deleted. */
    public function update(User $user, mixed $record): bool
    {
        return $record->name !== Permissions::SUPER_ADMIN_ROLE && parent::update($user, $record);
    }

    public function delete(User $user, mixed $record): bool
    {
        return $record->name !== Permissions::SUPER_ADMIN_ROLE && parent::delete($user, $record);
    }
}
