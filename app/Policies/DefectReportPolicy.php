<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DefectReport;
use App\Models\User;

class DefectReportPolicy
{
    /**
     * Übersicht "Defekte".
     */
    public function viewAny(User $user): bool
    {
        return $this->isPruefer($user);
    }

    /**
     * Defekt melden: jede Rolle.
     */
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, DefectReport $report): bool
    {
        return $this->isPruefer($user);
    }

    private function isPruefer(User $user): bool
    {
        return $user->hasRole(UserRole::Pruefer, UserRole::Admin);
    }
}
