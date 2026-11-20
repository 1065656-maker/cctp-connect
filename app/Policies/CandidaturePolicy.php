<?php

namespace App\Policies;

use App\Models\Candidature;
use App\Models\User;

class CandidaturePolicy
{
    /** Voir un dossier et ses pièces : son propriétaire, ou le personnel autorisé. */
    public function view(User $user, Candidature $candidature): bool
    {
        return $user->id === $candidature->user_id || $user->can('candidatures.voir');
    }

    /** Modifier / téléverser / supprimer / soumettre : uniquement le propriétaire, et tant que le dossier est modifiable. */
    public function modifier(User $user, Candidature $candidature): bool
    {
        return $user->id === $candidature->user_id && $candidature->estModifiable();
    }
}
