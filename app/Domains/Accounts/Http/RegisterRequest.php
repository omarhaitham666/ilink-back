<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use App\Domains\Accounts\Gender;
use App\Domains\Accounts\PasswordPolicy;
use App\Domains\Accounts\RegisterUserData;
use Illuminate\Validation\Rule;

final class RegisterRequest extends UsernameRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        foreach (['first_name', 'last_name'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => trim(preg_replace('/\p{Zs}+/u', ' ', $this->input($key)))]);
            }
        }
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $name = ['bail', 'required', 'string', 'min:2', 'max:50', "regex:/\\A(?:\\p{L}\\p{M}*)+(?:[ '’\\-](?:\\p{L}\\p{M}*)+)*\\z/u"];

        return parent::rules() + [
            'first_name' => $name,
            'last_name' => $name,
            'email' => ['required', 'string', 'max:254', 'email:rfc'],
            'password' => PasswordPolicy::RULES,
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('UTC')->subYearsNoOverflow(config('accounts.minimum_age'))->toDateString()],
            'gender' => ['required', Rule::enum(Gender::class)],
            'accept_terms' => ['required', 'accepted'],
            'terms_version' => ['required', 'string', 'max:20'],
            'privacy_version' => ['required', 'string', 'max:20'],
        ] + array_fill_keys(['id', 'public_id', 'status', 'deleted_at', 'accepted_at', 'created_at', 'updated_at', 'email_verified_at', 'remember_token', 'user_id'], 'missing');
    }

    public function toDto(): RegisterUserData
    {
        $input = $this->validated();

        return new RegisterUserData(
            $input['first_name'],
            $input['last_name'],
            $input['username'],
            $input['email'],
            $input['password'],
            $input['birth_date'],
            Gender::from($input['gender']),
            $input['terms_version'],
            $input['privacy_version'],
        );
    }
}
