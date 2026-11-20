<?php

namespace Tests\Feature;

use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->formation = $this->creerFormation('f-un');
    }

    private function creerFormation(string $slug): Formation
    {
        $categorie = Categorie::firstOrCreate(['slug' => 'info'], ['nom' => 'Info']);

        return Formation::create(['categorie_id' => $categorie->id, 'titre' => 'Formation '.$slug, 'slug' => $slug, 'statut' => 'publiee', 'description' => 'Texte']);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function creerSession(int $capacite = 2, string $statut = 'ouverte', ?Formation $formation = null): SessionFormation
    {
        return SessionFormation::create([
            'formation_id' => ($formation ?? $this->formation)->id, 'capacite_max' => $capacite, 'statut' => $statut,
            'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(10)->addHours(3),
        ]);
    }

    private function acceptee(?User $candidat = null, ?Formation $formation = null, string $statut = 'acceptee'): Candidature
    {
        return Candidature::create([
            'user_id' => ($candidat ?? $this->userWithRole('candidat'))->id,
            'formation_id' => ($formation ?? $this->formation)->id, 'statut' => $statut,
            'numero_dossier' => 'CCTP-2026-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
            'motivation' => 'Motivation', 'soumise_le' => now(),
        ]);
    }

    private function inscrire(Candidature $c, SessionFormation $s, ?User $par = null)
    {
        return $this->actingAs($par ?? $this->userWithRole('gestionnaire'))
            ->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $s->id]);
    }

    public function test_inscription_d_un_candidat_accepte(): void
    {
        $candidat = $this->userWithRole('candidat');
        $c = $this->acceptee($candidat);
        $s = $this->creerSession();
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->inscrire($c, $s, $gestionnaire)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inscriptions', ['user_id' => $candidat->id, 'session_id' => $s->id, 'statut' => 'confirmee']);
        $this->assertSame('inscription_confirmee', $c->fresh()->statut);
        $this->assertTrue($candidat->fresh()->hasRole('apprenant'));
        $this->assertSame(1, $candidat->notifications()->count());
        $this->assertDatabaseHas('logs_activites', ['user_id' => $gestionnaire->id, 'action' => 'inscription.creee']);
    }

    public function test_seule_une_candidature_acceptee_peut_etre_inscrite(): void
    {
        $c = $this->acceptee(null, null, 'soumise');

        $this->inscrire($c, $this->creerSession())->assertSessionHasErrors('session_id');
        $this->assertSame(0, Inscription::count());
    }

    public function test_session_d_une_autre_formation_ou_non_ouverte_refusee(): void
    {
        $c = $this->acceptee();
        $gestionnaire = $this->userWithRole('gestionnaire');

        $autre = $this->creerFormation('f-deux');
        $this->inscrire($c, $this->creerSession(5, 'ouverte', $autre), $gestionnaire)->assertSessionHasErrors('session_id');
        $this->inscrire($c, $this->creerSession(5, 'planifiee'), $gestionnaire)->assertSessionHasErrors('session_id');

        $this->assertSame(0, Inscription::count());
    }

    public function test_la_derniere_place_marque_la_session_complete_et_bloque_la_suivante(): void
    {
        $s = $this->creerSession(1);
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->inscrire($this->acceptee(), $s, $gestionnaire)->assertSessionHasNoErrors();
        $this->assertSame('complete', $s->fresh()->statut);

        $this->inscrire($this->acceptee(), $s, $gestionnaire)->assertSessionHasErrors('session_id');
        $this->assertSame(1, Inscription::where('statut', 'confirmee')->count());
    }

    public function test_annuler_libere_la_place_et_permet_de_reinscrire(): void
    {
        $s = $this->creerSession(1);
        $c = $this->acceptee();
        $gestionnaire = $this->userWithRole('gestionnaire');
        $this->inscrire($c, $s, $gestionnaire);
        $inscription = Inscription::first();

        $this->actingAs($gestionnaire)->patch("/admin/inscriptions/{$inscription->id}/annuler")->assertSessionHasNoErrors();

        $this->assertSame('annulee', $inscription->fresh()->statut);
        $this->assertSame('ouverte', $s->fresh()->statut);
        $this->assertSame('acceptee', $c->fresh()->statut);

        $this->inscrire($c->fresh(), $s->fresh(), $gestionnaire)->assertSessionHasNoErrors();
        $this->assertSame(1, Inscription::count()); // même ligne réactivée (une inscription par personne et par session)
        $this->assertSame('confirmee', Inscription::first()->statut);
    }

    public function test_controle_d_acces(): void
    {
        $c = $this->acceptee();
        $s = $this->creerSession();

        $this->inscrire($c, $s, $this->userWithRole('candidat'))->assertForbidden();
        $this->inscrire($c, $s, $this->userWithRole('formateur'))->assertForbidden();
        $this->actingAs($this->userWithRole('candidat'))->get("/admin/sessions/{$s->id}/participants")->assertForbidden();
        $this->actingAs($this->userWithRole('gestionnaire'))->get("/admin/sessions/{$s->id}/participants")->assertOk();
    }

    public function test_la_page_admin_du_dossier_propose_les_sessions_disponibles(): void
    {
        $c = $this->acceptee();
        $this->creerSession(3);

        $this->actingAs($this->userWithRole('gestionnaire'))->get("/admin/candidatures/{$c->id}")
            ->assertOk()->assertSee('Inscrire le candidat')->assertSee('3 place(s) restante(s)');
    }

    public function test_mes_formations_n_affiche_que_les_siennes(): void
    {
        $moi = $this->userWithRole('candidat');
        $autre = $this->userWithRole('candidat');
        $formationAutre = $this->creerFormation('formation-autre');
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->inscrire($this->acceptee($moi), $this->creerSession(5), $gestionnaire);
        $this->inscrire($this->acceptee($autre, $formationAutre), $this->creerSession(5, 'ouverte', $formationAutre), $gestionnaire);

        $this->actingAs($moi)->get('/mes-formations')->assertOk()->assertSee('Formation f-un')->assertDontSee('Formation formation-autre');
    }

    public function test_la_fiche_publique_affiche_les_places_restantes(): void
    {
        $s = $this->creerSession(5);
        $this->inscrire($this->acceptee(), $s);

        $this->get('/formations/f-un')->assertOk()->assertSee('4 place(s) restante(s) sur 5');
    }
}
