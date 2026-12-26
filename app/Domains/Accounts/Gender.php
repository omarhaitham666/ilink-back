<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
}
