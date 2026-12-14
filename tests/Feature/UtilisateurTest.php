<?php

namespace Tests\Feature;

use App\Models\Attestation;
use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Document;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UtilisateurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
    }

    private function utilisateur(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['statut' => 'actif'], $attrs));
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function codesRoles(User $user): array
    {
        return $user->fresh()->roles->pluck('code')->sort()->values()->all();
    }

    /** Candidature + pièce + inscription + attestation pour une personne. */
    private function historique(User $user): array
    {
        $categorie = Categorie::firstOrCreate(['slug' => 'info'], ['nom' => 'Info']);
        $formation = Formation::create(['categorie_id' => $categorie->id, 'titre' => 'Reseaux avances', 'slug' => 'reseaux-'.uniqid(), 'statut' => 'publiee', 'description' => 'T', 'duree_heures' => 20]);
        $session = SessionFormation::create(['formation_id' => $formation->id, 'capacite_max' => 10, 'statut' => 'terminee', 'date_debut' => '2026-03-01 09:00', 'date_fin' => '2026-03-05 17:00']);
        $inscription = Inscription::create(['user_id' => $user->id, 'session_id' => $session->id, 'statut' => 'confirmee', 'inscrit_le' => now()]);
        $attestation = Attestation::create([
            'inscription_id' => $inscription->id, 'numero' => 'ATT-2026-70001', 'code_verification' => str_repeat('a', 32),
            'nom_apprenant' => $user->name, 'intitule_formation' => 'Reseaux avances',
            'date_debut' => '2026-03-01', 'date_fin' => '2026-03-05', 'delivree_le' => '2026-03-06',
        ]);
        $candidature = Candidature::create([
            'user_id' => $user->id, 'formation_id' => $formation->id, 'statut' => 'inscription_confirmee',
            'numero_dossier' => 'CCTP-2026-70001', 'motivation' => 'Motivation personnelle', 'observations_internes' => 'Note interne', 'soumise_le' => now(),
        ]);
        Storage::disk('local')->put('candidatures/'.$candidature->id.'/piece.pdf', 'contenu');
        $document = Document::create([
            'candidature_id' => $candidature->id, 'type' => 'piece_identite', 'nom_original' => 'identite.pdf',
            'chemin_prive' => 'candidatures/'.$candidature->id.'/piece.pdf', 'mime' => 'application/pdf', 'taille_octets' => 7, 'hash_sha256' => str_repeat('b', 64),
        ]);

        return [$candidature, $document, $attestation];
    }

    public function test_acces_reserve_a_l_administration(): void
    {
        $this->get('/admin/utilisateurs')->assertRedirect('/login');
        foreach (['candidat', 'formateur', 'gestionnaire'] as $role) {
            $this->actingAs($this->utilisateur($role))->get('/admin/utilisateurs')->assertForbidden();
        }
        $this->actingAs($this->utilisateur('admin'))->get('/admin/utilisateurs')->assertOk();
    }

    public function test_liste_avec_recherche_et_filtres(): void
    {
        $this->utilisateur('candidat', ['name' => 'Awa Diop', 'email' => 'awa@example.com']);
        $this->utilisateur('gestionnaire', ['name' => 'Moussa Ba', 'email' => 'moussa@example.com']);
        $this->utilisateur('candidat', ['name' => 'Fatou Sow', 'email' => 'fatou@example.com', 'statut' => 'desactive']);
        $admin = $this->utilisateur('admin');

        $this->actingAs($admin)->get('/admin/utilisateurs?q=Diop')->assertSee('Awa Diop')->assertDontSee('Moussa Ba');
        $this->actingAs($admin)->get('/admin/utilisateurs?q=moussa@')->assertSee('Moussa Ba')->assertDontSee('Awa Diop');
        $this->actingAs($admin)->get('/admin/utilisateurs?role=gestionnaire')->assertSee('Moussa Ba')->assertDontSee('Awa Diop');
        $this->actingAs($admin)->get('/admin/utilisateurs?statut=desactive')->assertSee('Fatou Sow')->assertDontSee('Awa Diop');
    }

    public function test_la_fiche_affiche_le_profil_et_l_historique(): void
    {
        $apprenant = $this->utilisateur('apprenant', ['name' => 'Awa Diop']);
        $this->historique($apprenant);

        $this->actingAs($this->utilisateur('admin'))->get("/admin/utilisateurs/{$apprenant->id}")
            ->assertOk()->assertSee('Awa Diop')->assertSee('CCTP-2026-70001')->assertSee('Reseaux avances')->assertSee('ATT-2026-70001');
    }

    public function test_modification_du_profil_par_l_administrateur(): void
    {
        $cible = $this->utilisateur('candidat');

        $this->actingAs($this->utilisateur('admin'))->put("/admin/utilisateurs/{$cible->id}", [
            'prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'awa.nouveau@example.com', 'telephone' => '+221 77 000 00 00', 'type_public' => 'etudiant',
        ])->assertSessionHasNoErrors();

        $cible->refresh();
        $this->assertSame('Awa Diop', $cible->name);
        $this->assertSame('awa.nouveau@example.com', $cible->email);
        $this->assertSame('etudiant', $cible->type_public);
    }

    public function test_modification_refusee_si_donnees_invalides(): void
    {
        $existant = $this->utilisateur('candidat', ['email' => 'pris@example.com']);
        $cible = $this->utilisateur('candidat');
        $admin = $this->utilisateur('admin');
        $base = ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'ok@example.com'];

        $this->actingAs($admin)->put("/admin/utilisateurs/{$cible->id}", array_merge($base, ['email' => 'pris@example.com']))->assertSessionHasErrors('email');
        $this->actingAs($admin)->put("/admin/utilisateurs/{$cible->id}", array_merge($base, ['telephone' => 'abc']))->assertSessionHasErrors('telephone');
        $this->actingAs($admin)->put("/admin/utilisateurs/{$cible->id}", array_merge($base, ['nom' => 'Diop123']))->assertSessionHasErrors('nom');
        $this->actingAs($admin)->put("/admin/utilisateurs/{$cible->id}", array_merge($base, ['prenom' => '']))->assertSessionHasErrors('prenom');
    }

    public function test_attribution_et_retrait_de_roles_gerables(): void
    {
        $cible = $this->utilisateur('candidat');

        $this->actingAs($this->utilisateur('admin'))->put("/admin/utilisateurs/{$cible->id}/roles", ['roles' => ['gestionnaire', 'apprenant']])->assertSessionHasNoErrors();

        $this->assertSame(['apprenant', 'gestionnaire'], $this->codesRoles($cible));
    }

    public function test_un_administrateur_ne_peut_pas_attribuer_le_role_administrateur_ni_un_role_inconnu(): void
    {
        $cible = $this->utilisateur('candidat');

        $this->actingAs($this->utilisateur('admin'))->put("/admin/utilisateurs/{$cible->id}/roles", ['roles' => ['admin', 'super_admin', 'hacker', 'gestionnaire']]);

        $this->assertSame(['gestionnaire'], $this->codesRoles($cible));
    }

    public function test_un_super_administrateur_peut_attribuer_le_role_administrateur(): void
    {
        $cible = $this->utilisateur('candidat');

        $this->actingAs($this->utilisateur('super_admin'))->put("/admin/utilisateurs/{$cible->id}/roles", ['roles' => ['admin']])->assertSessionHasNoErrors();

        $this->assertSame(['admin'], $this->codesRoles($cible));
    }

    public function test_le_role_formateur_est_conserve(): void
    {
        $cible = $this->utilisateur('formateur');
        $cible->roles()->attach(Role::where('code', 'candidat')->value('id'));

        $this->actingAs($this->utilisateur('admin'))->put("/admin/utilisateurs/{$cible->id}/roles", ['roles' => []])->assertSessionHasNoErrors();

        $this->assertSame(['formateur'], $this->codesRoles($cible)); // candidat retiré, formateur conservé
    }

    public function test_les_comptes_proteges_et_son_propre_compte_ne_se_modifient_pas(): void
    {
        $admin = $this->utilisateur('admin');
        $autreAdmin = $this->utilisateur('admin');
        $super = $this->utilisateur('super_admin');
        $donnees = ['prenom' => 'A', 'nom' => 'B', 'email' => 'x@example.com'];

        foreach ([$autreAdmin, $super, $admin] as $cible) {
            $this->actingAs($admin)->put("/admin/utilisateurs/{$cible->id}", $donnees)->assertForbidden();
            $this->actingAs($admin)->put("/admin/utilisateurs/{$cible->id}/roles", ['roles' => ['candidat']])->assertForbidden();
            $this->actingAs($admin)->patch("/admin/utilisateurs/{$cible->id}/statut", ['statut' => 'desactive'])->assertForbidden();
            $this->actingAs($admin)->post("/admin/utilisateurs/{$cible->id}/reinitialiser")->assertForbidden();
            $this->actingAs($admin)->post("/admin/utilisateurs/{$cible->id}/anonymiser", ['confirmation' => 'ANONYMISER'])->assertForbidden();
        }

        // La fiche reste consultable, en lecture seule
        $this->actingAs($admin)->get("/admin/utilisateurs/{$autreAdmin->id}")->assertOk()->assertSee('Ce compte est protégé');
        $this->actingAs($admin)->get("/admin/utilisateurs/{$admin->id}")->assertOk()->assertSee('votre propre compte');

        // Un super administrateur peut agir sur un administrateur
        $this->actingAs($super)->patch("/admin/utilisateurs/{$autreAdmin->id}/statut", ['statut' => 'desactive'])->assertSessionHasNoErrors();
        $this->assertSame('desactive', $autreAdmin->fresh()->statut);
    }

    public function test_desactivation_et_reactivation(): void
    {
        $cible = $this->utilisateur('candidat');
        $admin = $this->utilisateur('admin');

        $this->actingAs($admin)->patch("/admin/utilisateurs/{$cible->id}/statut", ['statut' => 'desactive'])->assertSessionHasNoErrors();
        $this->assertSame('desactive', $cible->fresh()->statut);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $admin->id, 'action' => 'utilisateur.statut:desactive', 'objet_id' => $cible->id]);

        $this->actingAs($admin)->patch("/admin/utilisateurs/{$cible->id}/statut", ['statut' => 'actif'])->assertSessionHasNoErrors();
        $this->assertSame('actif', $cible->fresh()->statut);

        $this->actingAs($admin)->patch("/admin/utilisateurs/{$cible->id}/statut", ['statut' => 'supprime'])->assertSessionHasErrors('statut');
    }

    public function test_creation_d_un_compte_sans_mot_de_passe_saisi(): void
    {
        Notification::fake();
        $admin = $this->utilisateur('admin');

        $this->actingAs($admin)->post('/admin/utilisateurs', ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'awa@example.com', 'role' => 'gestionnaire'])
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'awa@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Awa Diop', $user->name);
        $this->assertSame(['gestionnaire'], $this->codesRoles($user));
        $this->assertSame('actif', $user->fresh()->statut);
        $this->assertFalse(Hash::check('password', $user->password));
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $admin->id, 'action' => 'utilisateur.cree:gestionnaire']);
    }

    public function test_roles_non_creables_et_donnees_invalides_refuses(): void
    {
        Notification::fake();
        $admin = $this->utilisateur('admin');
        $this->utilisateur('candidat', ['email' => 'pris@example.com']);
        $base = ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'nouveau@example.com', 'role' => 'candidat'];

        foreach (['admin', 'super_admin', 'formateur', 'inconnu'] as $role) {
            $this->actingAs($admin)->post('/admin/utilisateurs', array_merge($base, ['role' => $role]))->assertSessionHasErrors('role');
        }
        $this->actingAs($admin)->post('/admin/utilisateurs', array_merge($base, ['email' => 'pris@example.com']))->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/admin/utilisateurs', array_merge($base, ['prenom' => '<b>x</b>']))->assertSessionHasErrors('prenom');
        $this->assertNull(User::where('email', 'nouveau@example.com')->first());

        // Un super administrateur peut créer un administrateur
        $this->actingAs($this->utilisateur('super_admin'))->post('/admin/utilisateurs', array_merge($base, ['role' => 'admin']))->assertSessionHasNoErrors();
        $this->assertSame(['admin'], $this->codesRoles(User::where('email', 'nouveau@example.com')->first()));
    }

    public function test_envoi_d_un_lien_de_reinitialisation(): void
    {
        Notification::fake();
        $cible = $this->utilisateur('candidat');

        $this->actingAs($this->utilisateur('admin'))->post("/admin/utilisateurs/{$cible->id}/reinitialiser")->assertSessionHasNoErrors();

        Notification::assertSentTo($cible, ResetPassword::class);
    }

    public function test_anonymisation_d_un_compte(): void
    {
        $cible = $this->utilisateur('apprenant', ['name' => 'Awa Diop', 'email' => 'awa@example.com', 'telephone' => '770000000']);
        [$candidature, $document, $attestation] = $this->historique($cible);
        $admin = $this->utilisateur('admin');

        // Mauvaise confirmation : rien ne change
        $this->actingAs($admin)->post("/admin/utilisateurs/{$cible->id}/anonymiser", ['confirmation' => 'oui'])->assertSessionHasErrors('confirmation');
        $this->assertSame('awa@example.com', $cible->fresh()->email);
        $this->assertSame(1, Document::count());

        $this->actingAs($admin)->post("/admin/utilisateurs/{$cible->id}/anonymiser", ['confirmation' => 'ANONYMISER'])->assertSessionHasNoErrors();

        $cible->refresh();
        $this->assertSame('Compte anonymisé', $cible->name);
        $this->assertSame('anonyme-'.$cible->id.'@anonyme.invalid', $cible->email);
        $this->assertNull($cible->telephone);
        $this->assertSame('desactive', $cible->statut);
        $this->assertSame(0, $cible->roles()->count());

        $this->assertSame(0, Document::count());                                   // pièces justificatives effacées
        Storage::disk('local')->assertMissing('candidatures/'.$candidature->id.'/piece.pdf');
        $candidature->refresh();
        $this->assertNull($candidature->motivation);                                // textes libres effacés
        $this->assertNull($candidature->observations_internes);
        $this->assertSame('CCTP-2026-70001', $candidature->numero_dossier);        // l'historique reste
        $this->assertSame('Titulaire anonymisé', $attestation->fresh()->nom_apprenant);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $admin->id, 'action' => 'utilisateur.anonymise']);
    }

    public function test_l_anonymisation_est_refusee_aux_personnes_non_habilitees(): void
    {
        $cible = $this->utilisateur('candidat');

        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/utilisateurs/{$cible->id}/anonymiser", ['confirmation' => 'ANONYMISER'])->assertForbidden();
        $this->actingAs($this->utilisateur('candidat'))->post("/admin/utilisateurs/{$cible->id}/anonymiser", ['confirmation' => 'ANONYMISER'])->assertForbidden();
        $this->assertNotSame('desactive', $cible->fresh()->statut);
    }
}
