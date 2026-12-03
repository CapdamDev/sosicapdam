<?php

namespace App\Policies;

class IpAddressPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'ip_addresses';
    }
}
