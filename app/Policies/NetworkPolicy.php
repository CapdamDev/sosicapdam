<?php

namespace App\Policies;

class NetworkPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'networks';
    }
}
