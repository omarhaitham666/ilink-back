<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->identifier)) {
            $this->merge(['identifier' => mb_strtolower(trim($this->identifier))]);
        }
    }

    public function rules(): array
    {
        return ['identifier' => ['required', 'string', 'max:254'], 'password' => ['required', 'string'], 'remember' => ['sometimes', 'boolean:strict']];
    }
}
