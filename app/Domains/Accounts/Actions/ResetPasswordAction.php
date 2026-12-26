<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Actions;

use App\Domains\Accounts\AccountStatus;
use App\Domains\Accounts\PasswordChanged;
use App\Domains\Accounts\PasswordPolicy;
use App\Domains\Accounts\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class ResetPasswordAction
{
    private function tokens(string $email): Builder
    {
        return DB::table(config('auth.passwords.users.table'))->where('email', $email);
    }

    public function execute(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): void
    {
        $user = User::where('email', $email)->where('status', AccountStatus::Active->value)->first();
        $broker = Password::broker('users');
        $snapshot = $this->tokens($email)->first();
        abort_unless($user && $snapshot && $broker->tokenExists($user, $token), 422);
        PasswordPolicy::check($password);
        $hash = Hash::make($password);
        DB::transaction(function () use ($user, $email, $snapshot, $hash, $broker): void {
            $account = User::whereKey($user->getKey())->where('email', $email)->where('status', AccountStatus::Active->value)->lockForUpdate()->first();
            abort_unless($account, 422);
            $current = $this->tokens($email)->lockForUpdate()->first();
            // The locked hash must be the exact hash verified by the broker outside the transaction.
            $cutoff = now('UTC')->subMinutes(config('auth.passwords.users.expire'))->toDateTimeString();
            abort_unless(
                $current && hash_equals($snapshot->token, $current->token)
                && $current->created_at === $snapshot->created_at
                && $current->created_at > $cutoff,
                422
            );
            $account->password = $hash;
            $account->setRememberToken(Str::random(60));
            abort_unless($account->save(), 500);
            $broker->deleteToken($account);
            DB::afterCommit(function () use ($account): void {
                if (in_array(config('mail.default'), ['smtp', 'array'], true)) {
                    \Illuminate\Support\defer(fn () => $account->notify(new PasswordChanged));
                }
            });
        });
    }
}
