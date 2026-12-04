<?php

namespace App\Policies;

class MailAccountPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'mail_accounts';
    }
}
