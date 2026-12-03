<?php

namespace App\Policies;

class EquipmentPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'equipment';
    }
}
