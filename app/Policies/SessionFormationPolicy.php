<?php

namespace App\Policies;

use App\Models\Inscription;
use App\Models\SessionFormation;
use App\Models\User;

class SessionFormationPolicy
{
    /** Animer (publier supports et annonces, voir les participants) : UNIQUEMENT le formateur affecté à cette session. */
    public function animer(User $user, SessionFormation $session): bool
    {
        $formateur = $session->formateur;

        return $formateur !== null && (int) $formateur->user_id === (int) $user->id;
    }

    /** Consulter le contenu d'une session : son formateur, le personnel de gestion, ou un apprenant inscrit (inscription confirmée). */
    public function consulter(User $user, SessionFormation $session): bool
    {
        return $this->animer($user, $session)
            || $user->can('sessions.gerer')
            || Inscription::where('session_id', $session->id)
                ->where('user_id', $user->id)->where('statut', 'confirmee')->exists();
    }
}
