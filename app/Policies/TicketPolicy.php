<?php

namespace App\Policies;

class TicketPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'tickets';
    }
}
