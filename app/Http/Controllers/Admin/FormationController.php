<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FormationRequest;
use App\Models\Categorie;
use App\Models\Formation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FormationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Formation::with('categorie');

        $q = $request->string('q')->trim()->toString();
        if ($q !== '') {
            $query->where('titre', 'like', '%'.addcslashes($q, '%_\\').'%');
        }

        $statut = $request->string('statut')->toString();
        if (in_array($statut, ['brouillon', 'publiee', 'archivee'], true)) {
            $query->where('statut', $statut);
        }

        return view('admin.formations.index', [
            'formations' => $query->orderByDesc('updated_at')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.formations.create', [
            'formation' => new Formation(['public_cible' => 'tous']),
            'categories' => Categorie::orderBy('nom')->get(),
        ]);
    }

    public function store(FormationRequest $request): RedirectResponse
    {
        $donnees = collect($request->validated())->except(['image', 'supprimer_image'])->all();
        if ($request->hasFile('image')) {
            $donnees['image'] = $request->file('image')->store('formations', 'public');
        }

        $formation = Formation::create($donnees + [
            'slug' => $this->slugUnique($request->input('titre')),
            'statut' => 'brouillon',
        ]);

        return redirect()->route('admin.formations.edit', $formation)
            ->with('succes', 'Formation créée en brouillon. Complétez-la puis publiez-la.');
    }

    public function edit(Formation $formation): View
    {
        return view('admin.formations.edit', [
            'formation' => $formation,
            'categories' => Categorie::orderBy('nom')->get(),
        ]);
    }

    public function update(FormationRequest $request, Formation $formation): RedirectResponse
    {
        // Le slug (adresse publique) reste stable même si le titre change.
        $donnees = collect($request->validated())->except(['image', 'supprimer_image'])->all();

        if ($request->hasFile('image')) {
            $this->supprimerImage($formation);
            $donnees['image'] = $request->file('image')->store('formations', 'public');
        } elseif ($request->boolean('supprimer_image')) {
            $this->supprimerImage($formation);
            $donnees['image'] = null;
        }

        $formation->update($donnees);

        return redirect()->route('admin.formations.edit', $formation)->with('succes', 'Formation enregistrée.');
    }

    /** Publier, dépublier (brouillon) ou archiver. Aucune suppression définitive. */
    public function changerStatut(Request $request, Formation $formation): RedirectResponse
    {
        $donnees = $request->validate(['statut' => ['required', 'in:brouillon,publiee,archivee']]);

        if ($donnees['statut'] === 'publiee' && blank($formation->description)) {
            return back()->withErrors(['statut' => 'Ajoutez une description avant de publier cette formation.']);
        }

        if ($donnees['statut'] === 'publiee' && (int) $formation->duree_heures < 1) {
            return back()->withErrors(['statut' => 'Renseignez la durée de la formation (en heures) avant de la publier.']);
        }

        $formation->update(['statut' => $donnees['statut']]);

        return back()->with('succes', 'Statut mis à jour.');
    }

    private function supprimerImage(Formation $formation): void
    {
        if ($formation->image) {
            Storage::disk('public')->delete($formation->image);
        }
    }

    private function slugUnique(string $titre): string
    {
        $base = Str::slug($titre) ?: 'formation';
        $slug = $base;
        $i = 2;
        while (Formation::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
