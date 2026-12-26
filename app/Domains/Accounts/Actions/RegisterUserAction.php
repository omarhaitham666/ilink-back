<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Actions;

use App\Domains\Accounts\AccountStatus;
use App\Domains\Accounts\PasswordPolicy;
use App\Domains\Accounts\RegisterUserData;
use App\Domains\Accounts\User;
use App\Domains\Accounts\Username;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RegisterUserAction
{
    public function execute(#[\SensitiveParameter] RegisterUserData $data): User
    {
        $terms = config('accounts.terms_version');
        $privacy = config('accounts.privacy_version');
        foreach ([$terms, $privacy] as $version) {
            abort_unless(is_string($version) && trim($version) !== '' && mb_strlen($version) <= 20, 503);
        }
        abort_if($data->terms !== $terms || $data->privacy !== $privacy, 409);
        if (! Username::available($data->username)) {
            self::conflict('username');
        }
        if (User::withTrashed()->where('email', $data->email)->exists()) {
            self::conflict('email');
        }
        PasswordPolicy::check($data->password);
        $hash = Hash::make($data->password);
        try {
            return DB::transaction(function () use ($data, $terms, $privacy, $hash): User {
                $user = new User;
                $user->public_id = (string) Str::ulid();
                $user->first_name = $data->firstName;
                $user->last_name = $data->lastName;
                $user->username = $data->username;
                $user->email = $data->email;
                $user->birth_date = $data->birthDate;
                $user->gender = $data->gender;
                $user->password = $hash;
                $user->status = AccountStatus::Active;
                abort_unless($user->save(), 500);
                $agreement = $user->agreements()->create(['terms_version' => $terms, 'privacy_version' => $privacy, 'accepted_at' => now('UTC')]);
                abort_unless($agreement->exists, 500);

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            $reason = $e->errorInfo[2] ?? '';
            foreach (['username', 'email'] as $field) {
                if (str_ends_with($reason, "uq_users_$field'") || $reason === "UNIQUE constraint failed: users.$field") {
                    self::conflict($field);
                }
            }
            throw $e;
        }
    }

    private static function conflict(string $field): never
    {
        throw ValidationException::withMessages([$field => $field === 'username' ? 'Username unavailable.' : 'Invalid value.']);
    }
}
