<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Inscription;
use App\Models\Seance;
use App\Models\SessionFormation;
use App\Models\SupportPedagogique;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MesFormationsController extends Controller
{
    /** Formations de l'apprenant connecté (uniquement les siennes). */
    public function index(Request $request): View
    {
        return view('mes-formations', [
            'inscriptions' => Inscription::with('session.formation', 'session.salle')
                ->where('user_id', $request->user()->id)->where('statut', '!=', 'annulee')
                ->get()->sortByDesc(fn ($i) => $i->session->date_debut),
        ]);
    }

    /** Page d'une session pour l'apprenant : informations, annonces et supports. */
    public function show(SessionFormation $session): View
    {
        Gate::authorize('consulter', $session);

        return view('mes-formations-session', [
            'session' => $session->load('formation', 'salle'),
            'annonces' => Annonce::where('session_id', $session->id)->latest()->get(),
            'supports' => SupportPedagogique::where('session_id', $session->id)->latest()->get(),
            'seances' => Seance::where('session_id', $session->id)->orderBy('date')->orderBy('heure_debut')->get(),
        ]);
    }
}
