<?php

namespace App\Http\Controllers;

use App\Models\Actualite;
use App\Models\Categorie;
use App\Models\Formation;
use App\Models\MessageContact;
use App\Models\Partenaire;
use App\Models\SessionFormation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function accueil(): View
    {
        $misesEnAvant = Formation::publiee()->where('mise_en_avant', true)
            ->with(['categorie', 'prochaineSession'])->orderBy('titre')->take(6)->get();

        return view('pages.accueil', [
            // Domaines : tous affichés, avec le nombre de formations publiées
            'categories' => Categorie::withCount(['formations as nb_formations' => fn ($f) => $f->publiee()])->orderBy('nom')->get(),
            'misesEnAvant' => $misesEnAvant,
            // Si le Centre n'a rien mis « à la une », on montre les dernières formations publiées (sans le présenter comme une sélection)
            'dernieresFormations' => $misesEnAvant->isEmpty()
                ? Formation::publiee()->with(['categorie', 'prochaineSession'])->latest()->take(3)->get()
                : collect(),
            'prochainesSessions' => SessionFormation::ouvertesAVenir()
                ->whereHas('formation', fn ($f) => $f->publiee())
                ->with(['formation', 'salle'])->orderBy('date_debut')->take(4)->get(),
            'actualites' => Actualite::publiee()->orderByDesc('publiee_le')->take(3)->get(),
            'partenaires' => Partenaire::where('actif', true)->orderBy('ordre')->orderBy('nom')->get(),
        ]);
    }

    public function apropos(): View
    {
        return view('pages.apropos');
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function envoyerContact(Request $request): RedirectResponse
    {
        $succes = redirect()->route('contact')->with('succes', 'Votre message a bien été envoyé. Nous vous répondrons dès que possible.');

        // Champ piège invisible : seul un robot le remplit. On feint le succès sans rien enregistrer.
        if ($request->filled('site_web')) {
            return $succes;
        }

        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'sujet' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        MessageContact::create($donnees);

        return $succes;
    }
}
