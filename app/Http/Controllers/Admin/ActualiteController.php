<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Actualite;
use App\Models\LogActivite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActualiteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Actualite::query();

        $statut = $request->string('statut')->toString();
        if (in_array($statut, ['brouillon', 'publiee', 'archivee'], true)) {
            $query->where('statut', $statut);
        }

        return view('admin.actualites.index', ['actualites' => $query->orderByDesc('updated_at')->paginate(15)->withQueryString()]);
    }

    public function create(): View
    {
        return view('admin.actualites.create', ['actualite' => new Actualite(['type' => 'actualite'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $this->valider($request);

        $actualite = Actualite::create(collect($donnees)->except('image')->all() + [
            'auteur_id' => $request->user()->id,
            'slug' => $this->slugUnique($donnees['titre']),
            'statut' => 'brouillon',
            'image' => $request->hasFile('image') ? $request->file('image')->store('actualites', 'public') : null,
        ]);

        return redirect()->route('admin.actualites.edit', $actualite)->with('succes', 'Enregistrée en brouillon. Publiez-la quand elle est prête.');
    }

    public function edit(Actualite $actualite): View
    {
        return view('admin.actualites.edit', ['actualite' => $actualite]);
    }

    public function update(Request $request, Actualite $actualite): RedirectResponse
    {
        $donnees = collect($this->valider($request))->except('image')->all();

        if ($request->hasFile('image')) {
            if ($actualite->image) {
                Storage::disk('public')->delete($actualite->image);
            }
            $donnees['image'] = $request->file('image')->store('actualites', 'public');
        }

        $actualite->update($donnees);

        return redirect()->route('admin.actualites.edit', $actualite)->with('succes', 'Modifications enregistrées.');
    }

    public function changerStatut(Request $request, Actualite $actualite): RedirectResponse
    {
        $donnees = $request->validate(['statut' => ['required', 'in:brouillon,publiee,archivee']]);

        $actualite->update([
            'statut' => $donnees['statut'],
            'publiee_le' => $donnees['statut'] === 'publiee' ? ($actualite->publiee_le ?? now()) : $actualite->publiee_le,
        ]);
        LogActivite::enregistrer($request->user(), 'actualite.statut:'.$donnees['statut'], $actualite, $request->ip());

        return back()->with('succes', 'Statut mis à jour.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(array_keys(Actualite::TYPES))],
            'contenu' => ['required', 'string', 'max:20000'],
            'date_evenement' => [
                Rule::requiredIf(fn () => in_array($request->input('type'), Actualite::TYPES_AVEC_DATE, true)),
                'nullable', 'date',
            ],
            // Pas de SVG (peut contenir du script) : formats raster uniquement
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'date_evenement.required' => 'Indiquez la date de cet événement.',
            'image.mimes' => 'Image refusée : JPG, PNG ou WebP uniquement.',
            'image.max' => 'Image trop lourde (2 Mo maximum).',
        ]);
    }

    private function slugUnique(string $titre): string
    {
        $base = Str::slug($titre) ?: 'actualite';
        $slug = $base;
        $i = 2;
        while (Actualite::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
