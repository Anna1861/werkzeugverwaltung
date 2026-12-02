<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    /**
     * Gerät anfragen (Ausleihe).
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Monteur, UserRole::Admin);
    }

    public function requestReturn(User $user, Loan $loan): bool
    {
        return $loan->user_id === $user->id;
    }

    public function approve(User $user, Loan $loan): bool
    {
        return $this->isLager($user);
    }

    public function reject(User $user, Loan $loan): bool
    {
        return $this->isLager($user);
    }

    public function confirmReturn(User $user, Loan $loan): bool
    {
        return $this->isLager($user);
    }

    private function isLager(User $user): bool
    {
        return $user->hasRole(UserRole::Lager, UserRole::Admin);
    }
}
