<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidature;
use App\Models\Inscription;
use App\Models\LogActivite;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Notifications\StatutCandidatureChange;
use App\Services\CandidatureMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InscriptionController extends Controller
{
    public function participants(SessionFormation $session): View
    {
        return view('admin.sessions.participants', [
            'session' => $session->load('formation', 'salle', 'formateur.user'),
            'inscriptions' => Inscription::with('user')->where('session_id', $session->id)->orderBy('inscrit_le')->get(),
        ]);
    }

    /** Inscrit un candidat ACCEPTÉ à une session ouverte de sa formation, si une place est libre. */
    public function store(Request $request, Candidature $candidature): RedirectResponse
    {
        if ($candidature->statut !== 'acceptee') {
            return back()->withErrors(['session_id' => 'Seule une candidature acceptée peut être inscrite à une session.']);
        }

        $donnees = $request->validate([
            'session_id' => ['required', 'integer', 'exists:sessions_formation,id'],
            'forcer' => ['nullable', 'boolean'],
        ]);

        // Inscrire dans une session complète est une décision administrative : réservée aux administrateurs.
        $forcer = $request->boolean('forcer');
        if ($forcer && ! $request->user()->hasRole('admin')) {
            return back()->withErrors(['session_id' => "Seul un administrateur peut inscrire au-delà de la capacité d'une session."]);
        }
        $horsCapacite = false;

        DB::transaction(function () use ($candidature, $donnees, $forcer, &$horsCapacite) {
            // Verrou sur la session : deux inscriptions simultanées ne peuvent pas dépasser la capacité.
            $session = SessionFormation::whereKey($donnees['session_id'])->lockForUpdate()->firstOrFail();

            if ((int) $session->formation_id !== (int) $candidature->formation_id) {
                throw ValidationException::withMessages(['session_id' => 'Cette session ne correspond pas à la formation demandée.']);
            }
            if ($session->statut !== 'ouverte' && ! ($forcer && $session->statut === 'complete')) {
                throw ValidationException::withMessages(['session_id' => $session->statut === 'complete'
                    ? 'Cette session est complète.'
                    : "Cette session n'est pas ouverte aux inscriptions."]);
            }

            $prises = $session->placesPrises();
            if ($prises >= $session->capacite_max) {
                if (! $forcer) {
                    throw ValidationException::withMessages(['session_id' => 'Cette session est complète.']);
                }
                $horsCapacite = true;
            }

            Inscription::updateOrCreate(
                ['user_id' => $candidature->user_id, 'session_id' => $session->id],
                ['candidature_id' => $candidature->id, 'statut' => 'confirmee', 'inscrit_le' => now()],
            );
            $candidature->update(['statut' => 'inscription_confirmee']);

            if ($session->statut === 'ouverte' && $prises + 1 >= $session->capacite_max) {
                $session->update(['statut' => 'complete']);
            }

            $candidature->user->roles()->syncWithoutDetaching([Role::where('code', 'apprenant')->value('id')]);
        });

        $candidature->user->notify(new StatutCandidatureChange($candidature->fresh('formation')));
        app(CandidatureMailer::class)->notifier($candidature->fresh(['formation', 'user']), 'inscription_confirmee');
        LogActivite::enregistrer($request->user(), $horsCapacite ? 'inscription.hors_capacite' : 'inscription.creee', $candidature, $request->ip());

        return back()->with('succes', 'Candidat inscrit à la session.');
    }

    /** Annule une inscription : la place est libérée et la candidature redevient « acceptée » (réinscription possible). */
    public function annuler(Request $request, Inscription $inscription): RedirectResponse
    {
        if ($inscription->statut !== 'confirmee') {
            return back()->withErrors(['inscription' => "Cette inscription n'est pas active."]);
        }

        DB::transaction(function () use ($inscription) {
            $session = SessionFormation::whereKey($inscription->session_id)->lockForUpdate()->firstOrFail();

            $inscription->update(['statut' => 'annulee']);

            if ($inscription->candidature_id) {
                Candidature::where('id', $inscription->candidature_id)
                    ->where('statut', 'inscription_confirmee')->update(['statut' => 'acceptee']);
            }

            if ($session->statut === 'complete' && $session->placesPrises() < $session->capacite_max) {
                $session->update(['statut' => 'ouverte']);
            }
        });

        if ($inscription->candidature_id && ($candidature = Candidature::with('formation', 'user')->find($inscription->candidature_id))) {
            $candidature->user->notify(new StatutCandidatureChange($candidature));
        }
        LogActivite::enregistrer($request->user(), 'inscription.annulee', $inscription, $request->ip());

        return back()->with('succes', 'Inscription annulée, la place est libérée.');
    }
}
