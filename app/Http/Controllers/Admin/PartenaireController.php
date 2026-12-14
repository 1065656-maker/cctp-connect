<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partenaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PartenaireController extends Controller
{
    public function index(): View
    {
        return view('admin.partenaires.index', ['partenaires' => Partenaire::orderBy('ordre')->orderBy('nom')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $this->valider($request);
        $logo = $request->hasFile('logo') ? $request->file('logo')->store('partenaires', 'public') : null;

        Partenaire::create(collect($donnees)->except('logo')->all() + ['logo' => $logo, 'actif' => $request->boolean('actif', true)]);

        return redirect()->route('admin.partenaires.index')->with('succes', 'Partenaire ajouté.');
    }

    public function edit(Partenaire $partenaire): View
    {
        return view('admin.partenaires.edit', ['partenaire' => $partenaire]);
    }

    public function update(Request $request, Partenaire $partenaire): RedirectResponse
    {
        $donnees = collect($this->valider($request))->except('logo')->all() + ['actif' => $request->boolean('actif')];

        if ($request->hasFile('logo')) {
            $this->supprimerLogo($partenaire);
            $donnees['logo'] = $request->file('logo')->store('partenaires', 'public');
        } elseif ($request->boolean('supprimer_logo')) {
            $this->supprimerLogo($partenaire);
            $donnees['logo'] = null;
        }

        $partenaire->update($donnees);

        return redirect()->route('admin.partenaires.index')->with('succes', 'Partenaire modifié.');
    }

    public function destroy(Partenaire $partenaire): RedirectResponse
    {
        $this->supprimerLogo($partenaire);
        $partenaire->delete();

        return redirect()->route('admin.partenaires.index')->with('succes', 'Partenaire supprimé.');
    }

    private function valider(Request $request): array
    {
        return array_merge($request->validate([
            'nom' => ['required', 'string', 'max:150'],
            // Seules les adresses http(s) sont acceptées : jamais de « javascript: »
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:9999'],
            // Pas de SVG (peut contenir du script) : formats raster uniquement
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], [
            'url.url' => "L'adresse du site doit commencer par http:// ou https://.",
            'logo.mimes' => 'Logo refusé : JPG, PNG ou WebP uniquement.',
            'logo.max' => 'Logo trop lourd (1 Mo maximum).',
        ]), ['ordre' => $request->integer('ordre')]); // un ordre vide vaut 0
    }

    private function supprimerLogo(Partenaire $partenaire): void
    {
        if ($partenaire->logo) {
            Storage::disk('public')->delete($partenaire->logo);
        }
    }
}
