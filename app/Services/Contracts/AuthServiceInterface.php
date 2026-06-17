<?php

namespace App\Services\Contracts;

use App\Models\User;

interface AuthServiceInterface
{
    public function login(string $email, string $password, ?string $deviceName = null): array;

    public function logout(User $user): void;
}
