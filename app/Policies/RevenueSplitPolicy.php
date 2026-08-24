<?php

namespace App\Policies;

use App\Models\RevenueSplit;
use App\Models\User;

class RevenueSplitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Financiero']);
    }

    public function view(User $user, RevenueSplit $revenueSplit): bool
    {
        return $this->viewAny($user);
    }
}
