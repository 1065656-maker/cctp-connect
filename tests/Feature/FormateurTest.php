<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Formateur;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\SupportPedagogique;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormateurTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
        $categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
        $this->formation = Formation::create([
            'categorie_id' => $categorie->id, 'titre' => 'Formation test', 'slug' => 'formation-test',
            'statut' => 'publiee', 'description' => 'Texte',
        ]);
    }

    private function utilisateur(string $role): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    /** @return array{0: User, 1: Formateur} */
    private function unFormateur(): array
    {
        $user = $this->utilisateur('formateur');

        return [$user, Formateur::create(['user_id' => $user->id])];
    }

    private function creerSession(?Formateur $formateur = null): SessionFormation
    {
        return SessionFormation::create([
            'formation_id' => $this->formation->id, 'formateur_id' => $formateur?->id, 'capacite_max' => 10,
            'statut' => 'ouverte', 'date_debut' => now()->addDays(5), 'date_fin' => now()->addDays(5)->addHours(3),
        ]);
    }

    private function inscrire(User $user, SessionFormation $session, string $statut = 'confirmee'): void
    {
        Inscription::create(['user_id' => $user->id, 'session_id' => $session->id, 'statut' => $statut, 'inscrit_le' => now()]);
    }

    private function pdf(string $nom = 'cours.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nom, 100, 'application/pdf');
    }

    public function test_un_formateur_ne_voit_que_ses_sessions(): void
    {
        [$moi, $monProfil] = $this->unFormateur();
        [, $autreProfil] = $this->unFormateur();
        $mienne = $this->creerSession($monProfil);
        $autre = $this->creerSession($autreProfil);

        $reponse = $this->actingAs($moi)->get('/formateur/sessions')->assertOk();
        $reponse->assertSee(route('formateur.sessions.show', $mienne), false);
        $reponse->assertDontSee(route('formateur.sessions.show', $autre), false);
    }

    public function test_acces_refuse_aux_non_formateurs_et_aux_autres_formateurs(): void
    {
        [$moi, $monProfil] = $this->unFormateur();
        [$autreUser] = $this->unFormateur();
        $session = $this->creerSession($monProfil);

        $this->get('/formateur/sessions')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/formateur/sessions')->assertForbidden();
        $this->actingAs($autreUser)->get("/formateur/sessions/{$session->id}")->assertForbidden();
        $this->actingAs($autreUser)->post("/formateur/sessions/{$session->id}/annonces", ['titre' => 'x', 'contenu' => 'y'])->assertForbidden();
        $this->actingAs($autreUser)->post("/formateur/sessions/{$session->id}/supports", ['titre' => 'x', 'fichier' => $this->pdf()])->assertForbidden();
        // même un administrateur non affecté ne peut pas animer la session
        $this->actingAs($this->utilisateur('admin'))->get("/formateur/sessions/{$session->id}")->assertForbidden();

        $this->actingAs($moi)->get("/formateur/sessions/{$session->id}")->assertOk();
    }

    public function test_publication_d_un_support_valide(): void
    {
        [$moi, $profil] = $this->unFormateur();
        $session = $this->creerSession($profil);

        $this->actingAs($moi)->post("/formateur/sessions/{$session->id}/supports", ['titre' => 'Cours 1', 'fichier' => $this->pdf()])
            ->assertSessionHasNoErrors();

        $support = SupportPedagogique::first();
        $this->assertNotNull($support);
        Storage::disk('local')->assertExists($support->chemin_prive);
        $this->assertStringNotContainsString('cours.pdf', $support->chemin_prive);
    }

    public function test_formats_interdits_refuses(): void
    {
        [$moi, $profil] = $this->unFormateur();
        $session = $this->creerSession($profil);

        $this->actingAs($moi)->post("/formateur/sessions/{$session->id}/supports", [
            'titre' => 'Piège', 'fichier' => UploadedFile::fake()->create('script.php', 5, 'text/x-php'),
        ])->assertSessionHasErrors('fichier');
        $this->actingAs($moi)->post("/formateur/sessions/{$session->id}/supports", [
            'titre' => 'Gros', 'fichier' => UploadedFile::fake()->create('gros.pdf', 21000, 'application/pdf'),
        ])->assertSessionHasErrors('fichier');

        $this->assertSame(0, SupportPedagogique::count());
    }

    public function test_l_apprenant_inscrit_voit_annonces_et_supports_et_telecharge(): void
    {
        [$formateurUser, $profil] = $this->unFormateur();
        $session = $this->creerSession($profil);
        $apprenant = $this->utilisateur('apprenant');
        $this->inscrire($apprenant, $session);

        $this->actingAs($formateurUser)->post("/formateur/sessions/{$session->id}/annonces", ['titre' => 'Bienvenue', 'contenu' => 'Rendez-vous lundi.']);
        $this->actingAs($formateurUser)->post("/formateur/sessions/{$session->id}/supports", ['titre' => 'Cours 1', 'fichier' => $this->pdf()]);
        $support = SupportPedagogique::first();

        $this->actingAs($apprenant)->get("/mes-formations/{$session->id}")->assertOk()->assertSee('Bienvenue')->assertSee('Cours 1');
        $this->actingAs($apprenant)->get("/sessions/{$session->id}/supports/{$support->id}")->assertOk();
    }

    public function test_un_non_inscrit_ou_un_inscrit_annule_n_a_aucun_acces(): void
    {
        [$formateurUser, $profil] = $this->unFormateur();
        $session = $this->creerSession($profil);
        $this->actingAs($formateurUser)->post("/formateur/sessions/{$session->id}/supports", ['titre' => 'Cours 1', 'fichier' => $this->pdf()]);
        $support = SupportPedagogique::first();

        $inconnu = $this->utilisateur('candidat');
        $annule = $this->utilisateur('apprenant');
        $this->inscrire($annule, $session, 'annulee');

        foreach ([$inconnu, $annule] as $personne) {
            $this->actingAs($personne)->get("/mes-formations/{$session->id}")->assertForbidden();
            $this->actingAs($personne)->get("/sessions/{$session->id}/supports/{$support->id}")->assertForbidden();
        }
        // un formateur d'une autre session non plus
        [$autreUser] = $this->unFormateur();
        $this->actingAs($autreUser)->get("/sessions/{$session->id}/supports/{$support->id}")->assertForbidden();
        // le personnel de gestion peut consulter
        $this->actingAs($this->utilisateur('gestionnaire'))->get("/sessions/{$session->id}/supports/{$support->id}")->assertOk();
    }

    public function test_un_support_d_une_autre_session_donne_404(): void
    {
        [$moi, $profil] = $this->unFormateur();
        $a = $this->creerSession($profil);
        $b = $this->creerSession($profil);
        $this->actingAs($moi)->post("/formateur/sessions/{$a->id}/supports", ['titre' => 'A', 'fichier' => $this->pdf()]);
        $support = SupportPedagogique::first();

        $this->actingAs($moi)->get("/sessions/{$b->id}/supports/{$support->id}")->assertNotFound();
        $this->actingAs($moi)->delete("/formateur/sessions/{$b->id}/supports/{$support->id}")->assertNotFound();
    }

    public function test_suppression_d_un_support_et_d_une_annonce(): void
    {
        [$moi, $profil] = $this->unFormateur();
        $session = $this->creerSession($profil);
        $this->actingAs($moi)->post("/formateur/sessions/{$session->id}/supports", ['titre' => 'Cours', 'fichier' => $this->pdf()]);
        $this->actingAs($moi)->post("/formateur/sessions/{$session->id}/annonces", ['titre' => 'Info', 'contenu' => 'Texte']);
        $support = SupportPedagogique::first();
        $annonce = Annonce::first();
        $chemin = $support->chemin_prive;

        $this->actingAs($moi)->delete("/formateur/sessions/{$session->id}/supports/{$support->id}")->assertSessionHasNoErrors();
        $this->actingAs($moi)->delete("/formateur/sessions/{$session->id}/annonces/{$annonce->id}")->assertSessionHasNoErrors();

        $this->assertSame(0, SupportPedagogique::count());
        $this->assertSame(0, Annonce::count());
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_le_html_des_annonces_est_echappe(): void
    {
        [$moi, $profil] = $this->unFormateur();
        $session = $this->creerSession($profil);
        $this->actingAs($moi)->post("/formateur/sessions/{$session->id}/annonces", ['titre' => 'T', 'contenu' => '<script>alert(1)</script>']);

        $this->actingAs($moi)->get("/formateur/sessions/{$session->id}")->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
