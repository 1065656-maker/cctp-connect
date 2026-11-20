<?php

namespace App\Http\Controllers;

use App\Models\Attestation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function formulaire(): View
    {
        return view('verification.formulaire');
    }

    public function rechercher(Request $request): RedirectResponse
    {
        $donnees = $request->validate(
            ['code' => ['required', 'string', 'regex:/^[a-fA-F0-9]{32}$/']],
            ['code.regex' => 'Code invalide : il comporte 32 caractères (chiffres et lettres a à f).'],
        );

        return redirect()->route('verification.afficher', strtolower($donnees['code']));
    }

    /** Page publique : n'affiche que le strict nécessaire (nom masqué, formation, dates, état). */
    public function afficher(string $code): View
    {
        $attestation = Attestation::where('code_verification', strtolower($code))->first();

        abort_if($attestation === null, 404);

        return view('verification.resultat', ['attestation' => $attestation]);
    }
}
