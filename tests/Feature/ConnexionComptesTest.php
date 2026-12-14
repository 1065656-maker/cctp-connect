<?php

namespace Tests\Feature;

use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Document;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConnexionComptesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_un_compte_actif_se_connecte_et_sa_derniere_connexion_est_enregistree(): void
    {
        $user = User::factory()->create(['statut' => 'actif']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->derniere_connexion_le);
    }

    public function test_un_compte_desactive_ne_peut_pas_se_connecter_et_en_est_informe(): void
    {
        $user = User::factory()->create(['statut' => 'desactive']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Ce compte est désactivé. Contactez le Centre.']);

        $this->assertGuest();
    }

    public function test_le_message_de_desactivation_n_est_pas_donne_sans_le_bon_mot_de_passe(): void
    {
        $user = User::factory()->create(['statut' => 'desactive']);

        $this->post('/login', ['email' => $user->email, 'password' => 'mauvais-mot-de-passe'])->assertSessionHasErrors('email');

        $this->assertStringNotContainsString('désactivé', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_une_session_ouverte_est_fermee_quand_le_compte_est_desactive(): void
    {
        $user = User::factory()->create(['statut' => 'desactive']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        $actif = User::factory()->create(['statut' => 'actif']);
        $this->actingAs($actif)->get('/dashboard')->assertOk();
    }

    public function test_la_suppression_de_profil_supprime_un_compte_sans_historique(): void
    {
        $user = User::factory()->create(['statut' => 'actif']);

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull(User::find($user->id));
    }

    public function test_la_suppression_de_profil_anonymise_un_compte_avec_historique(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['statut' => 'actif', 'prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'awa@example.com']);
        $categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
        $formation = Formation::create(['categorie_id' => $categorie->id, 'titre' => 'F', 'slug' => 'f', 'statut' => 'publiee', 'description' => 'T', 'duree_heures' => 10]);
        $candidature = Candidature::create(['user_id' => $user->id, 'formation_id' => $formation->id, 'statut' => 'soumise', 'numero_dossier' => 'CCTP-2026-70002', 'motivation' => 'Texte', 'soumise_le' => now()]);
        Storage::disk('local')->put('candidatures/x/piece.pdf', 'contenu');
        Document::create(['candidature_id' => $candidature->id, 'type' => 'cv', 'nom_original' => 'cv.pdf', 'chemin_prive' => 'candidatures/x/piece.pdf', 'mime' => 'application/pdf', 'taille_octets' => 7, 'hash_sha256' => str_repeat('c', 64)]);

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertGuest();
        $anonyme = User::find($user->id);
        $this->assertNotNull($anonyme);                                   // la ligne existe encore (historique conservé)
        $this->assertSame('Compte anonymisé', $anonyme->name);
        $this->assertSame('anonyme-'.$user->id.'@anonyme.invalid', $anonyme->email);
        $this->assertSame('desactive', $anonyme->statut);
        $this->assertSame(0, Document::count());
        Storage::disk('local')->assertMissing('candidatures/x/piece.pdf');
        $this->assertSame('CCTP-2026-70002', $candidature->fresh()->numero_dossier);
        $this->assertNull($candidature->fresh()->motivation);
    }
}
