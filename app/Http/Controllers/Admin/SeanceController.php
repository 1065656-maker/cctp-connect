<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogActivite;
use App\Models\Seance;
use App\Models\SessionFormation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeanceController extends Controller
{
    public function index(SessionFormation $session): View
    {
        $session->load('formation', 'salle');
        $seances = $session->seances()->orderBy('date')->orderBy('heure_debut')->get();

        return view('admin.sessions.seances', [
            'session' => $session,
            'seances' => $seances,
            'programmees' => (int) $seances->sum('duree_minutes'),
            'total' => $session->dureeFormationMinutes(),
        ]);
    }

    public function store(Request $request, SessionFormation $session): RedirectResponse
    {
        $donnees = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'theme' => ['nullable', 'string', 'max:200'],
        ], [
            'heure_fin.after' => "L'heure de fin doit être postérieure à l'heure de début.",
            'date.required' => 'La date de la séance est obligatoire.',
        ]);

        $erreur = $this->erreurPour($session->load('formation'), $donnees['date'], $donnees['heure_debut'], $donnees['heure_fin']);
        if ($erreur) {
            return back()->withInput()->withErrors(['date' => $erreur]);
        }

        $seance = Seance::create([
            'session_id' => $session->id,
            'date' => $donnees['date'],
            'heure_debut' => Seance::normaliser($donnees['heure_debut']),
            'heure_fin' => Seance::normaliser($donnees['heure_fin']),
            'duree_minutes' => Seance::minutesEntre($donnees['heure_debut'], $donnees['heure_fin']),
            'theme' => $donnees['theme'] ?? null,
        ]);
        LogActivite::enregistrer($request->user(), 'seance.ajoutee', $seance, $request->ip());

        return back()->with('succes', 'Séance ajoutée.');
    }

    /** Répartit automatiquement les heures : une séance par jour choisi de la période, dans la limite de la durée de la formation. */
    public function generer(Request $request, SessionFormation $session): RedirectResponse
    {
        $donnees = $request->validate([
            'jours' => ['required', 'array', 'min:1'],
            'jours.*' => ['integer', 'between:1,7'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
        ], [
            'jours.required' => 'Choisissez au moins un jour de la semaine.',
            'heure_fin.after' => "L'heure de fin doit être postérieure à l'heure de début.",
        ]);

        $session->load('formation');
        $minutes = Seance::minutesEntre($donnees['heure_debut'], $donnees['heure_fin']);
        $total = $session->dureeFormationMinutes();
        $programmees = $session->minutesProgrammees();
        $debut = Seance::normaliser($donnees['heure_debut']);
        $fin = Seance::normaliser($donnees['heure_fin']);
        $ajoutees = 0;

        for ($jour = $session->date_debut->copy()->startOfDay(); $jour->lte($session->date_fin->copy()->startOfDay()); $jour->addDay()) {
            if (! in_array($jour->dayOfWeekIso, array_map('intval', $donnees['jours']), true)) {
                continue;
            }
            if ($total !== null && $programmees + $minutes > $total) {
                break; // la durée de la formation est atteinte
            }
            $date = $jour->toDateString();
            $chevauche = Seance::where('session_id', $session->id)->where('date', $date)
                ->where('heure_debut', '<', $fin)->where('heure_fin', '>', $debut)->exists();
            if ($chevauche) {
                continue;
            }

            Seance::create([
                'session_id' => $session->id, 'date' => $date, 'heure_debut' => $debut, 'heure_fin' => $fin, 'duree_minutes' => $minutes,
            ]);
            $programmees += $minutes;
            $ajoutees++;
        }

        if ($ajoutees === 0) {
            return back()->withInput()->withErrors(['jours' => 'Aucune séance ajoutée : les jours choisis ne tombent pas dans la période, les créneaux existent déjà, ou la durée de la formation est déjà atteinte.']);
        }
        LogActivite::enregistrer($request->user(), 'seance.generation', $session, $request->ip());

        return back()->with('succes', "$ajoutees séance(s) ajoutée(s).");
    }

    public function destroy(SessionFormation $session, Seance $seance): RedirectResponse
    {
        abort_unless($seance->session_id === $session->id, 404);
        $seance->delete();

        return back()->with('succes', 'Séance supprimée.');
    }

    private function erreurPour(SessionFormation $session, string $date, string $debut, string $fin): ?string
    {
        $periodeDebut = $session->date_debut->toDateString();
        $periodeFin = $session->date_fin->toDateString();
        if ($date < $periodeDebut || $date > $periodeFin) {
            return 'La date doit être comprise dans la période de la session (du '.$session->date_debut->format('d/m/Y').' au '.$session->date_fin->format('d/m/Y').').';
        }

        $d = Seance::normaliser($debut);
        $f = Seance::normaliser($fin);
        $chevauche = Seance::where('session_id', $session->id)->where('date', $date)
            ->where('heure_debut', '<', $f)->where('heure_fin', '>', $d)->exists();
        if ($chevauche) {
            return 'Cette séance chevauche une autre séance du même jour.';
        }

        $total = $session->dureeFormationMinutes();
        if ($total !== null) {
            $programmees = $session->minutesProgrammees();
            if ($programmees + Seance::minutesEntre($debut, $fin) > $total) {
                return sprintf(
                    'Cette séance dépasserait la durée de la formation (%s) : il reste %s à programmer.',
                    Seance::formaterMinutes($total), Seance::formaterMinutes(max(0, $total - $programmees)),
                );
            }
        }

        return null;
    }
}
