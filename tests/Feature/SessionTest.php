<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Formateur;
use App\Models\Formation;
use App\Models\Role;
use App\Models\Salle;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->formation = $this->creerFormation('Formation test', 'formation-test');
    }

    private function creerFormation(string $titre, string $slug): Formation
    {
        $categorie = Categorie::firstOrCreate(['slug' => 'info'], ['nom' => 'Info']);

        return Formation::create([
            'categorie_id' => $categorie->id, 'titre' => $titre, 'slug' => $slug,
            'statut' => 'publiee', 'description' => 'Texte',
        ]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function formateur(): Formateur
    {
        return Formateur::create(['user_id' => User::factory()->create(['statut' => 'actif'])->id]);
    }

    private function poster(array $extra = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->userWithRole('gestionnaire'))->post('/admin/sessions', array_merge([
            'formation_id' => $this->formation->id,
            'date_debut' => '2027-03-01 09:00', 'date_fin' => '2027-03-01 12:00',
            'capacite_max' => 20, 'statut' => 'planifiee',
        ], $extra));
    }

    public function test_controle_d_acces(): void
    {
        $this->get('/admin/sessions')->assertRedirect('/login');
        $this->actingAs($this->userWithRole('candidat'))->get('/admin/sessions')->assertForbidden();
        $this->actingAs($this->userWithRole('formateur'))->get('/admin/salles')->assertForbidden();
        $this->actingAs($this->userWithRole('gestionnaire'))->get('/admin/sessions')->assertOk();
        // Gérer les formateurs exige la permission utilisateurs.gerer (administrateur, pas gestionnaire)
        $this->actingAs($this->userWithRole('gestionnaire'))->get('/admin/formateurs')->assertForbidden();
        $this->actingAs($this->userWithRole('admin'))->get('/admin/formateurs')->assertOk();
    }

    public function test_creation_d_une_session(): void
    {
        $this->poster()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sessions_formation', ['formation_id' => $this->formation->id, 'capacite_max' => 20]);
    }

    public function test_dates_incoherentes_refusees(): void
    {
        $this->poster(['date_fin' => '2027-03-01 08:00'])->assertSessionHasErrors('date_fin');
        $this->assertSame(0, SessionFormation::count());
    }

    public function test_conflit_de_salle_detecte_mais_creneaux_consecutifs_acceptes(): void
    {
        $salle = Salle::create(['nom' => 'Salle 1', 'capacite' => 30]);
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->poster(['salle_id' => $salle->id], $gestionnaire)->assertSessionHasNoErrors();
        $this->poster(['salle_id' => $salle->id, 'date_debut' => '2027-03-01 11:00', 'date_fin' => '2027-03-01 14:00'], $gestionnaire)
            ->assertSessionHasErrors('salle_id');
        $this->assertSame(1, SessionFormation::count());

        // fin = début suivant : pas de chevauchement
        $this->poster(['salle_id' => $salle->id, 'date_debut' => '2027-03-01 12:00', 'date_fin' => '2027-03-01 15:00'], $gestionnaire)
            ->assertSessionHasNoErrors();
        $this->assertSame(2, SessionFormation::count());
    }

    public function test_conflit_de_formateur_detecte(): void
    {
        $formateur = $this->formateur();
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->poster(['formateur_id' => $formateur->id], $gestionnaire);
        $this->poster(['formateur_id' => $formateur->id, 'date_debut' => '2027-03-01 10:00', 'date_fin' => '2027-03-01 11:00'], $gestionnaire)
            ->assertSessionHasErrors('formateur_id');
    }

    public function test_une_session_annulee_ne_bloque_pas_le_creneau(): void
    {
        $salle = Salle::create(['nom' => 'Salle 1', 'capacite' => 30]);
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->poster(['salle_id' => $salle->id, 'statut' => 'annulee'], $gestionnaire);
        $this->poster(['salle_id' => $salle->id], $gestionnaire)->assertSessionHasNoErrors();

        $this->assertSame(2, SessionFormation::count());
    }

    public function test_modifier_une_session_ne_entre_pas_en_conflit_avec_elle_meme(): void
    {
        $salle = Salle::create(['nom' => 'Salle 1', 'capacite' => 30]);
        $gestionnaire = $this->userWithRole('gestionnaire');
        $this->poster(['salle_id' => $salle->id], $gestionnaire);
        $session = SessionFormation::first();

        $this->actingAs($gestionnaire)->put("/admin/sessions/{$session->id}", [
            'formation_id' => $this->formation->id, 'salle_id' => $salle->id,
            'date_debut' => '2027-03-01 09:00', 'date_fin' => '2027-03-01 12:00',
            'capacite_max' => 25, 'statut' => 'ouverte',
        ])->assertSessionHasNoErrors();

        $this->assertSame(25, $session->fresh()->capacite_max);
    }

    public function test_capacite_superieure_a_la_salle_refusee(): void
    {
        $salle = Salle::create(['nom' => 'Petite salle', 'capacite' => 10]);

        $this->poster(['salle_id' => $salle->id, 'capacite_max' => 20])->assertSessionHasErrors('capacite_max');
    }

    public function test_seules_les_sessions_ouvertes_a_venir_sont_publiques(): void
    {
        $alpha = Salle::create(['nom' => 'Salle Alpha', 'capacite' => 30]);
        $beta = Salle::create(['nom' => 'Salle Beta', 'capacite' => 30]);
        $gamma = Salle::create(['nom' => 'Salle Gamma', 'capacite' => 30]);
        $base = ['formation_id' => $this->formation->id, 'capacite_max' => 20];

        SessionFormation::create($base + ['salle_id' => $alpha->id, 'statut' => 'ouverte', 'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(10)->addHours(3)]);
        SessionFormation::create($base + ['salle_id' => $beta->id, 'statut' => 'planifiee', 'date_debut' => now()->addDays(11), 'date_fin' => now()->addDays(11)->addHours(3)]);
        SessionFormation::create($base + ['salle_id' => $gamma->id, 'statut' => 'ouverte', 'date_debut' => now()->subDays(5), 'date_fin' => now()->subDays(5)->addHours(3)]);

        $this->get('/formations/formation-test')->assertOk()->assertSee('Salle Alpha')->assertDontSee('Salle Beta')->assertDontSee('Salle Gamma');
        $this->get('/calendrier')->assertOk()->assertSee('Salle Alpha')->assertDontSee('Salle Beta')->assertDontSee('Salle Gamma');
    }

    public function test_filtre_disponibilite_du_catalogue(): void
    {
        $autre = $this->creerFormation('Sans session', 'sans-session');
        SessionFormation::create([
            'formation_id' => $this->formation->id, 'capacite_max' => 20, 'statut' => 'ouverte',
            'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(10)->addHours(3),
        ]);

        $this->get('/formations?dispo=1')->assertSee('Formation test')->assertDontSee('Sans session');
    }

    public function test_ajout_d_un_formateur_par_l_administrateur(): void
    {
        $compte = User::factory()->create(['email' => 'prof@example.com', 'statut' => 'actif']);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post('/admin/formateurs', ['email' => 'prof@example.com', 'specialites' => 'Reseaux'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('formateurs', ['user_id' => $compte->id, 'specialites' => 'Reseaux']);
        $this->assertTrue($compte->fresh()->hasRole('formateur'));

        $this->actingAs($admin)->post('/admin/formateurs', ['email' => 'inconnu@example.com'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/admin/formateurs', ['email' => 'prof@example.com'])->assertSessionHasErrors('email');
    }
}
