<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class InspectionPolicy
{
    /**
     * Seite "Prüffristen".
     */
    public function viewAny(User $user): bool
    {
        return $this->isPruefer($user);
    }

    /**
     * Prüfung erfassen.
     */
    public function create(User $user): bool
    {
        return $this->isPruefer($user);
    }

    private function isPruefer(User $user): bool
    {
        return $user->hasRole(UserRole::Pruefer, UserRole::Admin);
    }
}
