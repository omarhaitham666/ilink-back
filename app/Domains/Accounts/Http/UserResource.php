<?php

declare(strict_types=1);

namespace App\Domains\Accounts\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['public_id' => $this->public_id, 'first_name' => $this->first_name, 'last_name' => $this->last_name, 'username' => $this->username, 'email_verified' => $this->email_verified_at !== null];
    }
}
