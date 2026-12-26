<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use App\Domains\Accounts\PasswordPolicy;

final class ResetPasswordRequest extends ForgotPasswordRequest
{
    public function rules(): array
    {
        return parent::rules() + ['token' => ['required', 'string', 'max:255'], 'password' => PasswordPolicy::RULES];
    }
}
