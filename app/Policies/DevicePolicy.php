<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Device;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Device $device): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Device $device): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Device $device): Response
    {
        if (! $this->canManage($user)) {
            return Response::deny();
        }

        return $device->activeLoan()->exists()
            ? Response::deny('Das Gerät ist aktuell angefragt oder ausgeliehen und kann nicht gelöscht werden.')
            : Response::allow();
    }

    private function canManage(User $user): bool
    {
        return $user->hasRole(UserRole::Pruefer, UserRole::Admin);
    }
}
