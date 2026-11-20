<?php

namespace App\Notifications;

use App\Models\Candidature;
use Illuminate\Notifications\Notification;

/**
 * Notification INTERNE (tableau de bord du candidat). Les emails sont gérés par
 * App\Services\CandidatureMailer (journal, file d'attente, anti-doublon).
 */
class StatutCandidatureChange extends Notification
{
    public function __construct(public Candidature $candidature)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'candidature_id' => $this->candidature->id,
            'statut' => $this->candidature->statut,
            'message' => sprintf('Votre candidature « %s » est passée au statut : %s.',
                $this->candidature->formation->titre, $this->candidature->libelleStatut()),
        ];
    }
}
