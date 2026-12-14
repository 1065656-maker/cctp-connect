<?php

namespace App\Services;

use App\Models\Attestation;
use App\Models\Candidature;
use App\Models\Document;
use App\Models\EmailLog;
use App\Models\Formateur;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Droit à l'effacement : un compte lié à des candidatures, inscriptions ou attestations ne peut pas être supprimé sans casser
 * l'historique du Centre. On l'ANONYMISE : les données personnelles disparaissent, les statistiques et l'historique restent.
 * L'opération est irréversible.
 */
class CompteAnonymiseur
{
    public function anonymiser(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Pièces justificatives : fichiers privés et lignes
            $candidatures = Candidature::where('user_id', $user->id)->pluck('id');
            foreach (Document::whereIn('candidature_id', $candidatures)->get() as $document) {
                Storage::disk('local')->delete($document->chemin_prive);
                $document->delete();
            }

            // Textes libres liés à la personne
            Candidature::where('user_id', $user->id)->update(['motivation' => null, 'observations_internes' => null, 'message_complement' => null]);

            // Le nom figé sur les attestations est remplacé (l'attestation reste vérifiable par son code)
            Attestation::whereIn('inscription_id', Inscription::where('user_id', $user->id)->pluck('id'))
                ->update(['nom_apprenant' => 'Titulaire anonymisé']);

            Formateur::where('user_id', $user->id)->update(['specialites' => null, 'biographie' => null]);
            EmailLog::where('user_id', $user->id)->update(['destinataire' => 'anonymise']);
            $user->notifications()->delete();
            $user->roles()->detach();

            // Les sessions ouvertes sont fermées
            try {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } catch (\Throwable) {
                // pilote de session sans table : rien à faire
            }

            $user->forceFill([
                'prenom' => 'Compte',
                'nom' => 'anonymisé',
                'email' => 'anonyme-'.$user->id.'@anonyme.invalid',
                'telephone' => null,
                'type_public' => null,
                'password' => Hash::make(Str::random(40)),
                'remember_token' => null,
                'email_verified_at' => null,
                'statut' => 'desactive',
            ])->save(); // le nom complet est recomposé : « Compte anonymisé »
        });
    }
}
