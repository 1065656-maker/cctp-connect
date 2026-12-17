<?php

namespace App\Http\Controllers\Formateur;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Formateur;
use App\Models\Inscription;
use App\Models\LogActivite;
use App\Models\Seance;
use App\Models\SessionFormation;
use App\Models\SupportPedagogique;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SessionController extends Controller
{
    private const EXTENSIONS = 'pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png';

    public function index(Request $request): View
    {
        $formateur = Formateur::where('user_id', $request->user()->id)->first();

        return view('formateur.sessions.index', [
            'sessions' => $formateur
                ? SessionFormation::with('formation', 'salle')->where('formateur_id', $formateur->id)->orderByDesc('date_debut')->get()
                : collect(),
        ]);
    }

    public function show(SessionFormation $session): View
    {
        Gate::authorize('animer', $session);

        return view('formateur.sessions.show', [
            'session' => $session->load('formation', 'salle'),
            'participants' => Inscription::with('user')->where('session_id', $session->id)->where('statut', 'confirmee')->get(),
            'supports' => SupportPedagogique::where('session_id', $session->id)->latest()->get(),
            'seances' => Seance::where('session_id', $session->id)->orderBy('date')->orderBy('heure_debut')->get(),
            'annonces' => Annonce::where('session_id', $session->id)->latest()->get(),
        ]);
    }

    public function storeSupport(Request $request, SessionFormation $session): RedirectResponse
    {
        Gate::authorize('animer', $session);

        $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'fichier' => ['required', 'file', 'mimes:'.self::EXTENSIONS, 'max:20480'],
        ], [
            'fichier.mimes' => 'Format refusé (PDF, Word, PowerPoint, Excel, JPG ou PNG).',
            'fichier.max' => 'Fichier trop volumineux (20 Mo maximum).',
        ]);

        $fichier = $request->file('fichier');
        $nom = Str::random(40).'.'.($fichier->guessExtension() ?: 'bin'); // nom aléatoire sur le disque
        $chemin = Storage::disk('local')->putFileAs('supports/'.$session->id, $fichier, $nom);

        $support = SupportPedagogique::create([
            'session_id' => $session->id,
            'titre' => $request->input('titre'),
            'nom_original' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/', '', $fichier->getClientOriginalName()), 250, ''),
            'chemin_prive' => $chemin,
            'mime' => $fichier->getMimeType(),
            'taille_octets' => $fichier->getSize(),
            'publie_par' => $request->user()->id,
        ]);
        LogActivite::enregistrer($request->user(), 'support.publie', $support, $request->ip());

        return back()->with('succes', 'Support publié.');
    }

    public function destroySupport(SessionFormation $session, SupportPedagogique $support): RedirectResponse
    {
        Gate::authorize('animer', $session);
        abort_unless($support->session_id === $session->id, 404);

        Storage::disk('local')->delete($support->chemin_prive);
        $support->delete();

        return back()->with('succes', 'Support supprimé.');
    }

    public function storeAnnonce(Request $request, SessionFormation $session): RedirectResponse
    {
        Gate::authorize('animer', $session);

        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:150'],
            'contenu' => ['required', 'string', 'max:5000'],
        ]);

        Annonce::create($donnees + ['session_id' => $session->id, 'auteur_id' => $request->user()->id]);

        return back()->with('succes', 'Annonce publiée.');
    }

    public function destroyAnnonce(SessionFormation $session, Annonce $annonce): RedirectResponse
    {
        Gate::authorize('animer', $session);
        abort_unless($annonce->session_id === $session->id, 404);

        $annonce->delete();

        return back()->with('succes', 'Annonce supprimée.');
    }
}
