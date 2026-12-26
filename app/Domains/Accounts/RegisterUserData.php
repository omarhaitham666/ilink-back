<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

final readonly class RegisterUserData
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $username,
        public string $email,
        #[\SensitiveParameter] public string $password,
        public string $birthDate,
        public Gender $gender,
        public string $terms,
        public string $privacy,
    ) {}
}
