<?php

namespace App\Policies;

class DirectoratePolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'directorates';
    }
}
