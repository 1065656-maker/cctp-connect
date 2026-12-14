<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Controller;
use App\Models\Candidature;
use App\Models\Inscription;
use App\Models\LogActivite;
use App\Models\Role;
use App\Models\User;
use App\Services\CompteAnonymiseur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UtilisateurController extends Controller
{
    /** Rôles attribuables à la main. « formateur » passe par la page Formateurs (profil + rôle), « super_admin » n'est jamais attribuable ici. */
    private const GERABLES = ['candidat', 'apprenant', 'gestionnaire'];

    private function gerables(User $acteur): array
    {
        return $acteur->hasRole('super_admin') ? [...self::GERABLES, 'admin'] : self::GERABLES;
    }

    /**
     * Règles de protection : on ne modifie jamais son propre compte ici (pas de verrouillage accidentel),
     * et seul un super administrateur peut agir sur un administrateur ou un autre super administrateur.
     */
    private function peutGerer(User $acteur, User $cible): bool
    {
        if ($acteur->is($cible)) {
            return false;
        }

        $protegee = $cible->roles()->whereIn('code', ['admin', 'super_admin'])->exists();

        return ! $protegee || $acteur->hasRole('super_admin');
    }

    private function exiger(Request $request, User $cible): void
    {
        abort_unless($this->peutGerer($request->user(), $cible), 403);
    }

    public function index(Request $request): View
    {
        $query = User::with('roles');

        $q = $request->string('q')->trim()->toString();
        if ($q !== '') {
            $motif = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('name', 'like', $motif)->orWhere('email', 'like', $motif));
        }

        $role = $request->string('role')->toString();
        if ($role !== '') {
            $query->whereHas('roles', fn ($r) => $r->where('code', $role));
        }

        $statut = $request->string('statut')->toString();
        if (in_array($statut, ['actif', 'desactive'], true)) {
            $query->where('statut', $statut);
        }

        return view('admin.utilisateurs.index', [
            'utilisateurs' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'libellesRoles' => Role::orderBy('id')->pluck('libelle', 'code'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.utilisateurs.create', [
            'libellesRoles' => Role::pluck('libelle', 'code')->only($this->gerables($request->user())),
        ]);
    }

    /** Crée un compte sans jamais connaître ni transmettre de mot de passe : la personne le définit via un lien envoyé par email. */
    public function store(Request $request): RedirectResponse
    {
        $gerables = $this->gerables($request->user());

        $donnees = $request->validate([
            'prenom' => ['required', 'string', 'max:100', RegisteredUserController::REGLE_NOM],
            'nom' => ['required', 'string', 'max:100', RegisteredUserController::REGLE_NOM],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', Rule::in($gerables)],
        ], [
            'role.in' => "Ce rôle ne peut pas être attribué ici (un formateur s'ajoute depuis la page Formateurs ; un administrateur ne peut être créé que par un super administrateur).",
        ]);

        $utilisateur = User::create([
            'prenom' => trim($donnees['prenom']),
            'nom' => trim($donnees['nom']),
            'email' => $donnees['email'],
            'password' => Hash::make(Str::random(40)),
        ]);
        $utilisateur->roles()->attach(Role::where('code', $donnees['role'])->value('id'));
        LogActivite::enregistrer($request->user(), 'utilisateur.cree:'.$donnees['role'], $utilisateur, $request->ip());

        $message = $this->envoyerLien($utilisateur)
            ? "Compte créé. Un email a été envoyé à {$utilisateur->email} pour définir le mot de passe."
            : "Compte créé, mais l'email n'a pas pu être envoyé. Utilisez « Envoyer un lien de réinitialisation » depuis la fiche du compte une fois l'envoi d'emails configuré.";

        return redirect()->route('admin.utilisateurs.show', $utilisateur)->with('succes', $message);
    }

    public function show(Request $request, User $utilisateur): View
    {
        $utilisateur->load('roles');

        return view('admin.utilisateurs.show', [
            'utilisateur' => $utilisateur,
            'candidatures' => Candidature::with('formation')->where('user_id', $utilisateur->id)->latest()->get(),
            'inscriptions' => Inscription::with(['session.formation', 'attestation'])->where('user_id', $utilisateur->id)->latest('inscrit_le')->get(),
            'journal' => LogActivite::where('user_id', $utilisateur->id)->latest('id')->take(15)->get(),
            'peutGerer' => $this->peutGerer($request->user(), $utilisateur),
            'estSoiMeme' => $request->user()->is($utilisateur),
            'gerables' => $this->gerables($request->user()),
            'libellesRoles' => Role::orderBy('id')->pluck('libelle', 'code'),
        ]);
    }

    public function update(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exiger($request, $utilisateur);

        $donnees = $request->validate([
            'prenom' => ['required', 'string', 'max:100', RegisteredUserController::REGLE_NOM],
            'nom' => ['required', 'string', 'max:100', RegisteredUserController::REGLE_NOM],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($utilisateur->id)],
            'telephone' => ['nullable', 'string', 'regex:/^[0-9+().\s-]{6,30}$/'],
            'type_public' => ['nullable', 'in:etudiant,professionnel,autre'],
        ], [
            'telephone.regex' => 'Numéro de téléphone invalide (chiffres, espaces, +, ( ) et tirets uniquement).',
        ]);

        $utilisateur->update($donnees);
        LogActivite::enregistrer($request->user(), 'utilisateur.modifie', $utilisateur, $request->ip());

        return back()->with('succes', 'Profil mis à jour.');
    }

    public function roles(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exiger($request, $utilisateur);

        $gerables = $this->gerables($request->user());
        $choisis = array_values(array_intersect((array) $request->input('roles', []), $gerables));

        // Les rôles non gérables ici (formateur, administrateur, super administrateur selon l'acteur) sont conservés tels quels.
        $conserves = $utilisateur->roles()->whereNotIn('code', $gerables)->pluck('code')->all();
        $ids = Role::whereIn('code', [...$conserves, ...$choisis])->pluck('id')->all();

        $utilisateur->roles()->sync($ids);
        LogActivite::enregistrer($request->user(), 'utilisateur.roles:'.implode(',', $choisis), $utilisateur, $request->ip());

        return back()->with('succes', 'Rôles mis à jour.');
    }

    public function statut(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exiger($request, $utilisateur);

        $donnees = $request->validate(['statut' => ['required', 'in:actif,desactive']]);
        $utilisateur->update(['statut' => $donnees['statut'], 'remember_token' => null]);

        if ($donnees['statut'] === 'desactive') {
            $this->fermerLesSessions($utilisateur);
        }
        LogActivite::enregistrer($request->user(), 'utilisateur.statut:'.$donnees['statut'], $utilisateur, $request->ip());

        return back()->with('succes', $donnees['statut'] === 'actif' ? 'Compte réactivé.' : 'Compte désactivé : la personne est déconnectée et ne peut plus se connecter.');
    }

    public function reinitialiser(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exiger($request, $utilisateur);

        LogActivite::enregistrer($request->user(), 'utilisateur.lien_reinitialisation', $utilisateur, $request->ip());

        return $this->envoyerLien($utilisateur)
            ? back()->with('succes', 'Lien de réinitialisation envoyé à '.$utilisateur->email.'.')
            : back()->withErrors(['reinitialisation' => "Le lien n'a pas pu être envoyé (envoi d'emails non configuré, ou demande trop rapprochée). Réessayez dans une minute."]);
    }

    /** Droit à l'effacement : irréversible, confirmation écrite obligatoire. */
    public function anonymiser(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exiger($request, $utilisateur);

        if (! $utilisateur->roles()->whereIn('code', ['admin', 'super_admin'])->doesntExist()) {
            abort(403);
        }
        $request->validate(['confirmation' => ['required', 'in:ANONYMISER']], [
            'confirmation.in' => 'Tapez exactement ANONYMISER pour confirmer cette opération irréversible.',
            'confirmation.required' => 'Tapez ANONYMISER pour confirmer cette opération irréversible.',
        ]);

        $identifiant = $utilisateur->id;
        app(CompteAnonymiseur::class)->anonymiser($utilisateur);
        LogActivite::enregistrer($request->user(), 'utilisateur.anonymise', $utilisateur->fresh(), $request->ip());

        return redirect()->route('admin.utilisateurs.show', $identifiant)->with('succes', 'Compte anonymisé : les données personnelles ont été effacées, l\'historique est conservé.');
    }

    private function envoyerLien(User $utilisateur): bool
    {
        try {
            return Password::broker()->sendResetLink(['email' => $utilisateur->email]) === Password::RESET_LINK_SENT;
        } catch (\Throwable) {
            return false;
        }
    }

    private function fermerLesSessions(User $utilisateur): void
    {
        try {
            DB::table('sessions')->where('user_id', $utilisateur->id)->delete();
        } catch (\Throwable) {
            // pilote de session sans table : le middleware déconnecte de toute façon à la requête suivante
        }
    }
}
