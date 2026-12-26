<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

final class User extends Authenticatable
{
    use HasFactory,Notifiable,SoftDeletes;

    protected $hidden = ['id', 'password', 'remember_token', 'birth_date', 'gender', 'email'];

    protected function casts(): array
    {
        return ['gender' => Gender::class, 'status' => AccountStatus::class, 'birth_date' => 'immutable_date', 'email_verified_at' => 'immutable_datetime'];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(UserAgreement::class);
    }
}
