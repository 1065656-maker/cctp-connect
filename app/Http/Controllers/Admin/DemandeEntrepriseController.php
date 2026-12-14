<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemandeEntreprise;
use App\Models\LogActivite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DemandeEntrepriseController extends Controller
{
    public function index(Request $request): View
    {
        $query = DemandeEntreprise::query();

        $statut = $request->string('statut')->toString();
        if (isset(DemandeEntreprise::STATUTS[$statut])) {
            $query->where('statut', $statut);
        }

        $q = $request->string('q')->trim()->toString();
        if ($q !== '') {
            $motif = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('entreprise', 'like', $motif)->orWhere('responsable', 'like', $motif)
                ->orWhere('reference', 'like', $motif));
        }

        return view('admin.entreprises.index', ['demandes' => $query->orderByDesc('id')->paginate(20)->withQueryString()]);
    }

    public function show(DemandeEntreprise $demande): View
    {
        return view('admin.entreprises.show', ['demande' => $demande]);
    }

    public function update(Request $request, DemandeEntreprise $demande): RedirectResponse
    {
        $donnees = $request->validate([
            'statut' => ['required', Rule::in(array_keys(DemandeEntreprise::STATUTS))],
            'notes_internes' => ['nullable', 'string', 'max:5000'],
        ]);

        $ancien = $demande->statut;
        $demande->update($donnees);
        LogActivite::enregistrer($request->user(), "demande_entreprise:$ancien>{$donnees['statut']}", $demande, $request->ip());

        return back()->with('succes', 'Demande mise à jour.');
    }
}
