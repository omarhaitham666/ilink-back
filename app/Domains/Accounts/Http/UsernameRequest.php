<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use App\Domains\Accounts\Username;
use Illuminate\Foundation\Http\FormRequest;

class UsernameRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->username)) {
            $this->merge(['username' => strtolower(trim($this->username))]);
        }
    }

    public function rules(): array
    {
        return ['username' => Username::RULES];
    }
}
