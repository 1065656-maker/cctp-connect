<?php

namespace Tests\Feature;

use App\Models\Attestation;
use App\Models\Categorie;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttestationTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
        $this->formation = Formation::create([
            'categorie_id' => $categorie->id, 'titre' => 'Reseaux avances', 'slug' => 'reseaux-avances',
            'statut' => 'publiee', 'description' => 'Texte',
        ]);
    }

    private function utilisateur(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(['statut' => 'actif'] + $attrs);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function creerSession(string $statut = 'terminee'): SessionFormation
    {
        return SessionFormation::create([
            'formation_id' => $this->formation->id, 'capacite_max' => 10, 'statut' => $statut,
            'date_debut' => now()->subDays(10), 'date_fin' => now()->subDays(7),
        ]);
    }

    private function inscrire(User $user, SessionFormation $session, string $statut = 'confirmee'): Inscription
    {
        return Inscription::create(['user_id' => $user->id, 'session_id' => $session->id, 'statut' => $statut, 'inscrit_le' => now()->subDays(20)]);
    }

    public function test_delivrance_d_une_attestation(): void
    {
        $apprenant = $this->utilisateur('apprenant', ['name' => 'Awa Diop']);
        $inscription = $this->inscrire($apprenant, $this->creerSession());
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post("/admin/inscriptions/{$inscription->id}/attestation")->assertSessionHasNoErrors();

        $a = Attestation::first();
        $this->assertNotNull($a);
        $this->assertSame(32, strlen($a->code_verification));
        $this->assertMatchesRegularExpression('/^ATT-\d{4}-\d{5}$/', $a->numero);
        $this->assertSame('Awa Diop', $a->nom_apprenant);
        $this->assertSame('Reseaux avances', $a->intitule_formation);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $gestionnaire->id, 'action' => 'attestation.delivree']);
    }

    public function test_conditions_de_delivrance(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $enCours = $this->inscrire($this->utilisateur('apprenant'), $this->creerSession('ouverte'));
        $annulee = $this->inscrire($this->utilisateur('apprenant'), $this->creerSession(), 'annulee');
        $ok = $this->inscrire($this->utilisateur('apprenant'), $this->creerSession());

        $this->actingAs($gestionnaire)->post("/admin/inscriptions/{$enCours->id}/attestation")->assertSessionHasErrors('attestation');
        $this->actingAs($gestionnaire)->post("/admin/inscriptions/{$annulee->id}/attestation")->assertSessionHasErrors('attestation');
        $this->assertSame(0, Attestation::count());

        $this->actingAs($gestionnaire)->post("/admin/inscriptions/{$ok->id}/attestation")->assertSessionHasNoErrors();
        $this->actingAs($gestionnaire)->post("/admin/inscriptions/{$ok->id}/attestation")->assertSessionHasErrors('attestation'); // pas de doublon
        $this->assertSame(1, Attestation::count());
    }

    public function test_delivrer_a_tous_ignore_les_inscriptions_annulees(): void
    {
        $session = $this->creerSession();
        $this->inscrire($this->utilisateur('apprenant'), $session);
        $this->inscrire($this->utilisateur('apprenant'), $session);
        $this->inscrire($this->utilisateur('apprenant'), $session, 'annulee');

        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/sessions/{$session->id}/attestations")->assertSessionHasNoErrors();

        $this->assertSame(2, Attestation::count());
    }

    public function test_acces_refuse_aux_non_autorises_pour_la_delivrance(): void
    {
        $inscription = $this->inscrire($this->utilisateur('apprenant'), $this->creerSession());

        $this->actingAs($this->utilisateur('candidat'))->post("/admin/inscriptions/{$inscription->id}/attestation")->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->post("/admin/inscriptions/{$inscription->id}/attestation")->assertForbidden();
        $this->assertSame(0, Attestation::count());
    }

    public function test_seul_le_titulaire_ou_le_personnel_voit_l_attestation(): void
    {
        $apprenant = $this->utilisateur('apprenant', ['name' => 'Awa Diop']);
        $inscription = $this->inscrire($apprenant, $this->creerSession());
        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/inscriptions/{$inscription->id}/attestation");
        $a = Attestation::first();

        auth()->logout();
        $this->get("/attestations/{$a->id}")->assertRedirect('/login');
        $this->actingAs($this->utilisateur('apprenant'))->get("/attestations/{$a->id}")->assertForbidden();
        $this->actingAs($apprenant)->get("/attestations/{$a->id}")->assertOk()->assertSee('Awa Diop')->assertSee('Reseaux avances')->assertSee($a->urlVerification())->assertSee('data-qr', false);
        $this->actingAs($this->utilisateur('gestionnaire'))->get("/attestations/{$a->id}")->assertOk();
    }

    public function test_la_verification_publique_masque_les_donnees_personnelles(): void
    {
        $apprenant = $this->utilisateur('apprenant', ['name' => 'Awa Diop', 'email' => 'awa.diop@example.com']);
        $inscription = $this->inscrire($apprenant, $this->creerSession());
        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/inscriptions/{$inscription->id}/attestation");
        $a = Attestation::first();
        auth()->logout();

        $this->get("/verification/{$a->code_verification}")->assertOk()
            ->assertSee('authentique et valide')->assertSee('A*** D***')->assertSee('Reseaux avances')->assertSee($a->numero)
            ->assertDontSee('Awa Diop')->assertDontSee('awa.diop@example.com');
    }

    public function test_attestation_revoquee_et_codes_inconnus(): void
    {
        $inscription = $this->inscrire($this->utilisateur('apprenant'), $this->creerSession());
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post("/admin/inscriptions/{$inscription->id}/attestation");
        $a = Attestation::first();

        $this->actingAs($this->utilisateur('candidat'))->patch("/admin/attestations/{$a->id}/revoquer")->assertForbidden();
        $this->actingAs($gestionnaire)->patch("/admin/attestations/{$a->id}/revoquer")->assertSessionHasNoErrors();
        auth()->logout();

        $this->get("/verification/{$a->code_verification}")->assertOk()->assertSee('révoquée');
        $this->get('/verification/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/verification/pas-un-code')->assertNotFound();
    }

    public function test_formulaire_de_verification(): void
    {
        $this->get('/verification')->assertOk();
        $this->post('/verification', ['code' => 'trop-court'])->assertSessionHasErrors('code');
        $this->post('/verification', ['code' => str_repeat('A', 32)])->assertRedirect('/verification/'.str_repeat('a', 32));
    }
}
