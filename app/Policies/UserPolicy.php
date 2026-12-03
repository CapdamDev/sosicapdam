<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'users';
    }

    /** Nobody can delete their own account from the panel. */
    public function delete(User $user, mixed $record): bool
    {
        return $user->isNot($record) && parent::delete($user, $record);
    }
}
