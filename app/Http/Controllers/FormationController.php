<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Formation;
use App\Models\SessionFormation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormationController extends Controller
{
    private const FILTRES = ['q', 'categorie', 'public', 'niveau', 'modalite', 'duree', 'dispo'];

    public function index(Request $request): View
    {
        $query = Formation::publiee()->with(['categorie', 'prochaineSession']);

        // Recherche par nom de formation (ou mot de la description) ; les caractères joker LIKE sont échappés
        $q = $request->string('q')->trim()->toString();
        if ($q !== '') {
            $motif = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('titre', 'like', $motif)->orWhere('description', 'like', $motif));
        }

        $categorie = $request->string('categorie')->toString();
        if ($categorie !== '') {
            $query->whereHas('categorie', fn ($c) => $c->where('slug', $categorie));
        }

        // Public cible : « tous » convient à tout le monde
        $public = $request->string('public')->toString();
        if (in_array($public, ['etudiants', 'professionnels'], true)) {
            $query->where(fn ($w) => $w->where('public_cible', $public)->orWhere('public_cible', 'tous'));
        }

        // Valeurs inconnues ignorées : jamais d'erreur, jamais de filtre sauvage
        $niveau = $request->string('niveau')->toString();
        if (isset(Formation::NIVEAUX[$niveau])) {
            $query->where('niveau', $niveau);
        }

        $modalite = $request->string('modalite')->toString();
        if (isset(Formation::MODALITES[$modalite])) {
            $query->where('modalite', $modalite);
        }

        match ($request->string('duree')->toString()) {
            'courte' => $query->where('duree_heures', '<=', 20),
            'moyenne' => $query->whereBetween('duree_heures', [21, 60]),
            'longue' => $query->where('duree_heures', '>', 60),
            default => null,
        };

        // Disponibilité : au moins une session ouverte à venir
        if ($request->boolean('dispo')) {
            $query->whereHas('sessions', fn ($s) => $s->ouvertesAVenir());
        }

        $filtresActifs = collect(self::FILTRES)->contains(fn ($cle) => $request->filled($cle));

        return view('formations.index', [
            'formations' => $query->orderByDesc('mise_en_avant')->orderBy('titre')->paginate(9)->withQueryString(),
            'categories' => Categorie::withCount(['formations as nb_formations' => fn ($f) => $f->publiee()])->orderBy('nom')->get(),
            // Les formations « à la une » sont choisies par le Centre ; elles ne s'affichent que sans filtre
            'misesEnAvant' => $filtresActifs
                ? collect()
                : Formation::publiee()->where('mise_en_avant', true)->with(['categorie', 'prochaineSession'])->orderBy('titre')->take(3)->get(),
            'filtresActifs' => $filtresActifs,
        ]);
    }

    public function show(string $slug): View
    {
        $formation = Formation::publiee()->with('categorie')->where('slug', $slug)->firstOrFail();

        $sessions = SessionFormation::visiblesAuPublic()
            ->where('formation_id', $formation->id)->with(['salle', 'formateur.user', 'seances'])->orderBy('date_debut')->get();

        return view('formations.show', ['formation' => $formation, 'sessions' => $sessions]);
    }
}
