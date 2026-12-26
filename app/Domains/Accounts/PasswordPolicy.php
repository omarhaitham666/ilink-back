<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class PasswordPolicy
{
    public const RULES = ['bail', 'required', 'string', 'min:15', 'max:128', 'confirmed'];

    public static function check(#[\SensitiveParameter] string $password): void
    {
        $hash = strtoupper(sha1($password));
        try {
            $response = Http::withHeaders(['Add-Padding' => 'true'])->connectTimeout(2)->timeout(4)->withoutRedirecting()->get('https://api.pwnedpasswords.com/range/'.substr($hash, 0, 5));
        } catch (ConnectionException) {
            abort(503);
        }
        abort_unless($response->ok(), 503);
        $valid = false;
        foreach (explode("\n", $response->body()) as $row) {
            if (trim($row) === '') {
                continue;
            }
            abort_unless(preg_match('/^([A-F0-9]{35}):([0-9]+)$/i', trim($row), $match), 503);
            $valid = true;
            if (strtoupper($match[1]) === substr($hash, 5) && (int) $match[2] > 0) {
                throw ValidationException::withMessages(['password' => 'Invalid value.']);
            }
        }
        abort_unless($valid, 503);
    }
}
