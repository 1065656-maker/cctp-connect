<?php

namespace App\Services;

use App\Models\Formateur;
use App\Models\Inscription;
use App\Models\Seance;
use App\Models\SessionFormation;
use App\Models\User;
use Illuminate\Support\Collection;

/** Séances et sessions d'une personne : apprenant (inscriptions confirmées) ou formateur (sessions qui lui sont attribuées). */
class EmploiDuTemps
{
    private function requeteSeances(bool $passees)
    {
        return Seance::with(['session.formation', 'session.salle', 'session.formateur.user'])
            ->when(! $passees, fn ($q) => $q->where('date', '>=', now()->toDateString()))
            ->orderBy('date')->orderBy('heure_debut');
    }

    // ---------- Apprenant ----------

    public function seancesApprenant(User $user, bool $passees = false): Collection
    {
        return $this->requeteSeances($passees)
            ->whereHas('session', fn ($s) => $s->where('statut', '!=', 'annulee')
                ->whereIn('id', Inscription::where('user_id', $user->id)->where('statut', 'confirmee')->select('session_id')))
            ->get();
    }

    /** Sessions de l'apprenant, à venir ou en cours, dont aucune séance n'est encore programmée. */
    public function sessionsSansSeancesApprenant(User $user): Collection
    {
        return SessionFormation::with(['formation', 'salle'])
            ->whereIn('id', Inscription::where('user_id', $user->id)->where('statut', 'confirmee')->select('session_id'))
            ->whereNotIn('statut', ['annulee', 'terminee'])->where('date_fin', '>=', now())
            ->whereDoesntHave('seances')->orderBy('date_debut')->get();
    }

    // ---------- Formateur ----------

    public function seancesFormateur(User $user, bool $passees = false): Collection
    {
        $formateur = Formateur::where('user_id', $user->id)->first();
        if (! $formateur) {
            return collect();
        }

        return $this->requeteSeances($passees)
            ->whereHas('session', fn ($s) => $s->where('formateur_id', $formateur->id)->where('statut', '!=', 'annulee'))
            ->get();
    }

    public function sessionsSansSeancesFormateur(User $user): Collection
    {
        $formateur = Formateur::where('user_id', $user->id)->first();
        if (! $formateur) {
            return collect();
        }

        return SessionFormation::with(['formation', 'salle'])
            ->where('formateur_id', $formateur->id)
            ->whereNotIn('statut', ['annulee', 'terminee'])->where('date_fin', '>=', now())
            ->whereDoesntHave('seances')->orderBy('date_debut')->get();
    }

    /** Nombre de participants confirmés par session (pour l'espace formateur). */
    public function participantsParSession(Collection $seances): array
    {
        return Inscription::whereIn('session_id', $seances->pluck('session_id')->unique())->where('statut', 'confirmee')
            ->selectRaw('session_id, count(*) as nb')->groupBy('session_id')->pluck('nb', 'session_id')->all();
    }
}
