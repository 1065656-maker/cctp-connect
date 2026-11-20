<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Formateur;
use App\Models\LogActivite;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FormateurController extends Controller
{
    public function index(): View
    {
        return view('admin.formateurs.index', [
            'formateurs' => Formateur::with('user')->withCount('sessions')->get()->sortBy('user.name'),
        ]);
    }

    /** Un formateur est un compte existant auquel on donne le rôle formateur (aucun mot de passe n'est créé ici). */
    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'email' => ['required', 'email'],
            'specialites' => ['nullable', 'string', 'max:255'],
            'biographie' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = User::where('email', $donnees['email'])->first();
        if (! $user) {
            return back()->withInput()->withErrors(['email' => "Aucun compte avec cet email. La personne doit d'abord créer son compte sur la plateforme."]);
        }
        if (Formateur::where('user_id', $user->id)->exists()) {
            return back()->withInput()->withErrors(['email' => 'Cette personne est déjà formateur.']);
        }

        $formateur = DB::transaction(function () use ($user, $donnees) {
            $formateur = Formateur::create(['user_id' => $user->id] + collect($donnees)->only(['specialites', 'biographie'])->all());
            $user->roles()->syncWithoutDetaching([Role::where('code', 'formateur')->value('id')]);

            return $formateur;
        });

        LogActivite::enregistrer($request->user(), 'formateur.ajoute', $formateur, $request->ip());

        return redirect()->route('admin.formateurs.index')->with('succes', 'Formateur ajouté.');
    }

    public function edit(Formateur $formateur): View
    {
        return view('admin.formateurs.edit', ['formateur' => $formateur->load('user')]);
    }

    public function update(Request $request, Formateur $formateur): RedirectResponse
    {
        $formateur->update($request->validate([
            'specialites' => ['nullable', 'string', 'max:255'],
            'biographie' => ['nullable', 'string', 'max:5000'],
        ]));

        return redirect()->route('admin.formateurs.index')->with('succes', 'Profil du formateur modifié.');
    }
}
