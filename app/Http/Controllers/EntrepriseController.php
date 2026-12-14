<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\DemandeEntreprise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EntrepriseController extends Controller
{
    public function index(): View
    {
        return view('entreprises.index', ['domaines' => Categorie::orderBy('nom')->pluck('nom')]);
    }

    public function envoyer(Request $request): RedirectResponse
    {
        // Champ piège invisible : seul un robot le remplit. On feint le succès sans rien enregistrer.
        if ($request->filled('site_web')) {
            return redirect()->route('entreprises')->with('reference', 'DE-0000-00000');
        }

        $donnees = $request->validate([
            'type_demande' => ['required', Rule::in(array_keys(DemandeEntreprise::TYPES))],
            'entreprise' => ['required', 'string', 'max:150'],
            'secteur' => ['required', 'string', 'max:150'],
            'responsable' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'telephone' => ['required', 'string', 'regex:/^[0-9+().\s-]{6,30}$/'],
            'domaine' => ['required', 'string', 'max:150'],
            'nombre_participants' => ['required', 'integer', 'min:1', 'max:1000'],
            'objectifs' => ['required', 'string', 'min:10', 'max:3000'],
            'modalite' => ['required', Rule::in(array_keys(DemandeEntreprise::MODALITES))],
            'message' => ['nullable', 'string', 'max:3000'],
            'consentement' => ['accepted'],
        ], [
            'telephone.regex' => 'Numéro de téléphone invalide (chiffres, espaces, +, ( ) et tirets uniquement).',
            'objectifs.min' => 'Décrivez vos objectifs en quelques mots (10 caractères minimum).',
            'consentement.accepted' => 'Vous devez accepter le traitement de ces informations pour envoyer votre demande.',
        ]);

        $demande = DemandeEntreprise::create(collect($donnees)->except('consentement')->all() + [
            'consentement_le' => now(),
            'statut' => 'nouvelle',
        ]);
        $demande->update(['reference' => sprintf('DE-%s-%05d', now()->format('Y'), $demande->id)]);

        return redirect()->route('entreprises')->with('reference', $demande->reference);
    }
}
