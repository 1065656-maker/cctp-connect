<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SessionRequest;
use App\Models\Formateur;
use App\Models\Formation;
use App\Models\LogActivite;
use App\Models\Salle;
use App\Models\SessionFormation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function index(Request $request): View
    {
        $query = SessionFormation::with(['formation', 'formateur.user', 'salle'])->withCount('seances');

        if ($request->filled('formation')) {
            $query->where('formation_id', (int) $request->input('formation'));
        }
        $statut = $request->string('statut')->toString();
        if (isset(SessionFormation::STATUTS[$statut])) {
            $query->where('statut', $statut);
        }
        if ($request->boolean('avenir')) {
            $query->where('date_debut', '>=', now());
        }

        return view('admin.sessions.index', [
            'sessions' => $query->orderByDesc('date_debut')->paginate(15)->withQueryString(),
            'formations' => Formation::orderBy('titre')->get(['id', 'titre']),
        ]);
    }

    public function create(): View
    {
        return view('admin.sessions.create', $this->listes(new SessionFormation(['statut' => 'planifiee', 'capacite_max' => 20])));
    }

    public function store(SessionRequest $request): RedirectResponse
    {
        $session = $this->enregistrer($request->validated(), null);
        if (blank($session->reference)) {
            $session->update(['reference' => sprintf('SES-%s-%04d', now()->format('Y'), $session->id)]);
        }
        LogActivite::enregistrer($request->user(), 'session.creee', $session, $request->ip());

        return redirect()->route('admin.sessions.index')->with('succes', 'Session créée.');
    }

    public function edit(SessionFormation $session): View
    {
        return view('admin.sessions.edit', $this->listes($session));
    }

    public function update(SessionRequest $request, SessionFormation $session): RedirectResponse
    {
        $this->enregistrer($request->validated(), $session);
        LogActivite::enregistrer($request->user(), 'session.modifiee', $session, $request->ip());

        return redirect()->route('admin.sessions.index')->with('succes', 'Session modifiée.');
    }

    /** Contrôle des conflits et enregistrement dans la même transaction. */
    private function enregistrer(array $donnees, ?SessionFormation $session): SessionFormation
    {
        // Modalité : « présentiel » par défaut à la création ; en modification, une valeur vide ne remplace pas l'existante.
        if (! $session) {
            $donnees['modalite'] = $donnees['modalite'] ?? 'presentiel';
        } elseif (array_key_exists('modalite', $donnees) && $donnees['modalite'] === null) {
            unset($donnees['modalite']);
        }

        return DB::transaction(function () use ($donnees, $session) {
            if ($donnees['statut'] !== 'annulee') {
                $erreurs = SessionFormation::verifierConflits(
                    $donnees['salle_id'] ?? null,
                    $donnees['formateur_id'] ?? null,
                    $donnees['date_debut'],
                    $donnees['date_fin'],
                    $session?->id,
                );
                if ($erreurs) {
                    throw ValidationException::withMessages($erreurs);
                }
            }

            if ($session) {
                $session->update($donnees);

                return $session;
            }

            return SessionFormation::create($donnees);
        });
    }

    private function listes(SessionFormation $session): array
    {
        return [
            'session' => $session,
            'formations' => Formation::where('statut', '!=', 'archivee')->orderBy('titre')->get(['id', 'titre']),
            'formateurs' => Formateur::with('user')->get()->sortBy('user.name'),
            'salles' => Salle::orderBy('nom')->get(),
        ];
    }
}
