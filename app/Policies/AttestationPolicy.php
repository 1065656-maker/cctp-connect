<?php

namespace App\Policies;

use App\Models\Attestation;
use App\Models\User;

class AttestationPolicy
{
    /** Consulter / imprimer : le titulaire, ou le personnel de gestion. */
    public function view(User $user, Attestation $attestation): bool
    {
        return (int) $attestation->inscription->user_id === (int) $user->id || $user->can('sessions.gerer');
    }
}
