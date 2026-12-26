<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

enum AccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Deactivated = 'deactivated';
    case Banned = 'banned';
}
