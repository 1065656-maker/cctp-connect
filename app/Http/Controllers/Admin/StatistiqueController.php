<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidature;
use App\Models\Formateur;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\SessionFormation;
use Illuminate\View\View;

class StatistiqueController extends Controller
{
    /** Tous les indicateurs sont calculés à partir des données réelles de la base (aucun chiffre saisi à la main). */
    public function index(): View
    {
        $soumises = Candidature::where('statut', '!=', 'brouillon');

        // Taux d'acceptation = acceptées / (acceptées + refusées) ; les dossiers encore en cours ne comptent pas.
        $parStatut = Candidature::selectRaw('statut, count(*) as nb')->groupBy('statut')->pluck('nb', 'statut');
        $acceptees = ($parStatut['acceptee'] ?? 0) + ($parStatut['inscription_confirmee'] ?? 0);
        $decidees = $acceptees + ($parStatut['refusee'] ?? 0);

        $stats = [
            'formations_publiees' => Formation::publiee()->count(),
            'candidatures_total' => (clone $soumises)->count(),
            // « En attente » = dossiers soumis dont la décision n'est pas encore prise
            'candidatures_en_attente' => Candidature::whereIn('statut', ['soumise', 'en_examen', 'complement'])->count(),
            'apprenants' => Inscription::where('statut', 'confirmee')->distinct()->count('user_id'),
            'formateurs' => Formateur::count(),
            'sessions_programmees' => SessionFormation::whereIn('statut', ['planifiee', 'ouverte'])->where('date_debut', '>=', now())->count(),
            'taux_acceptation' => $decidees > 0 ? round($acceptees / $decidees * 100, 1) : null,

            'par_formation' => Inscription::where('inscriptions.statut', 'confirmee')
                ->join('sessions_formation as s', 's.id', '=', 'inscriptions.session_id')
                ->join('formations as f', 'f.id', '=', 's.formation_id')
                ->selectRaw('f.titre as titre, count(*) as nb')->groupBy('f.id', 'f.titre')
                ->orderByDesc('nb')->limit(10)->get(),

            'plus_demandees' => Candidature::where('candidatures.statut', '!=', 'brouillon')
                ->join('formations as f', 'f.id', '=', 'candidatures.formation_id')
                ->selectRaw('f.titre as titre, count(*) as nb')->groupBy('f.id', 'f.titre')
                ->orderByDesc('nb')->limit(5)->get(),

            'repartition_public' => Candidature::where('candidatures.statut', '!=', 'brouillon')
                ->join('users as u', 'u.id', '=', 'candidatures.user_id')
                ->selectRaw('u.type_public as type, count(*) as nb')->groupBy('u.type_public')->get()
                ->mapWithKeys(fn ($l) => [$l->type ?? 'non_renseigne' => (int) $l->nb]),

            'par_mois' => $this->candidaturesParMois(),
        ];

        return view('admin.statistiques', ['stats' => $stats]);
    }

    /** Candidatures soumises par mois, sur les 12 derniers mois (les mois vides valent 0). */
    private function candidaturesParMois(): array
    {
        $debut = now()->subMonths(11)->startOfMonth();

        $comptes = Candidature::whereNotNull('soumise_le')->where('soumise_le', '>=', $debut)
            ->get(['soumise_le'])->groupBy(fn ($c) => $c->soumise_le->format('Y-m'))->map->count();

        $mois = [];
        for ($i = 0; $i < 12; $i++) {
            $cle = $debut->copy()->addMonths($i)->format('Y-m');
            $mois[$cle] = (int) ($comptes[$cle] ?? 0);
        }

        return $mois;
    }
}
