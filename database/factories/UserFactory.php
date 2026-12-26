<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domains\Accounts\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return ['first_name' => 'Omar', 'last_name' => 'Ali', 'username' => 'u'.Str::lower(Str::random(16)), 'public_id' => (string) Str::ulid(), 'email' => fake()->unique()->safeEmail(), 'birth_date' => '2000-01-01', 'gender' => 'male', 'status' => 'active', 'password' => Hash::make(Str::random(32))];
    }
}
