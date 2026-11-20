<?php

namespace App\Services;

use App\Jobs\EnvoyerEmailCandidature;
use App\Models\Candidature;
use App\Models\EmailLog;
use Illuminate\Database\UniqueConstraintViolationException;
use InvalidArgumentException;

class CandidatureMailer
{
    /**
     * Prépare l'email d'un événement de candidature et le met en file d'envoi.
     * Retourne null si cet événement a déjà été notifié (aucun doublon).
     */
    public function notifier(Candidature $candidature, string $evenement): ?EmailLog
    {
        $texte = config("emails.evenements.$evenement");
        if ($texte === null) {
            throw new InvalidArgumentException("Événement d'email inconnu : $evenement");
        }

        $candidature->loadMissing('user', 'formation');

        // Un événement = une candidature + un statut atteint à un instant donné (updated_at au moment du changement).
        // Rejouer le même événement (double clic, requête répétée) donne la même clé, donc aucun second email.
        $cle = $candidature->id.':'.$evenement.':'.$candidature->updated_at->timestamp;

        if (EmailLog::where('cle_unique', $cle)->exists()) {
            return null;
        }

        try {
            $log = EmailLog::create([
                'candidature_id' => $candidature->id,
                'user_id' => $candidature->user_id,
                'evenement' => $evenement,
                'cle_unique' => $cle,
                'destinataire' => $candidature->user->email,
                'sujet' => $texte['sujet'],
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // deux requêtes simultanées : l'autre a déjà créé l'entrée
        }

        EnvoyerEmailCandidature::dispatch($log->id);

        return $log;
    }
}
