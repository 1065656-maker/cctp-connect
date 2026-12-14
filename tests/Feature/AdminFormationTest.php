<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Formation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFormationTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $categorie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->categorie = Categorie::create(['nom' => 'Informatique', 'slug' => 'informatique']);
    }

    private function userWithRole(string $code): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $code)->value('id'));

        return $user;
    }

    private function donnees(array $extra = []): array
    {
        return array_merge([
            'categorie_id' => $this->categorie->id,
            'titre' => 'Initiation au reseau',
            'public_cible' => 'tous',
            'duree_heures' => 20,
        ], $extra);
    }

    public function test_visiteur_redirige_vers_la_connexion(): void
    {
        $this->get('/admin/formations')->assertRedirect('/login');
    }

    public function test_candidat_et_formateur_sont_refuses(): void
    {
        $this->actingAs($this->userWithRole('candidat'))->get('/admin/formations')->assertForbidden();
        $this->actingAs($this->userWithRole('formateur'))->get('/admin/formations')->assertForbidden();
        $this->actingAs($this->userWithRole('candidat'))->post('/admin/formations', $this->donnees())->assertForbidden();
    }

    public function test_gestionnaire_voit_la_liste(): void
    {
        $this->actingAs($this->userWithRole('gestionnaire'))->get('/admin/formations')->assertOk();
    }

    public function test_creation_en_brouillon_avec_slug(): void
    {
        $this->actingAs($this->userWithRole('gestionnaire'))->post('/admin/formations', $this->donnees());

        $this->assertDatabaseHas('formations', ['titre' => 'Initiation au reseau', 'slug' => 'initiation-au-reseau', 'statut' => 'brouillon']);
    }

    public function test_deux_titres_identiques_donnent_deux_slugs_differents(): void
    {
        $gestionnaire = $this->userWithRole('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/formations', $this->donnees());
        $this->actingAs($gestionnaire)->post('/admin/formations', $this->donnees());

        $this->assertDatabaseHas('formations', ['slug' => 'initiation-au-reseau']);
        $this->assertDatabaseHas('formations', ['slug' => 'initiation-au-reseau-2']);
    }

    public function test_validation_refuse_les_donnees_invalides(): void
    {
        $this->actingAs($this->userWithRole('gestionnaire'))
            ->post('/admin/formations', ['titre' => '', 'categorie_id' => 999, 'public_cible' => 'x', 'cout' => -5])
            ->assertSessionHasErrors(['titre', 'categorie_id', 'public_cible', 'cout']);
    }

    public function test_impossible_de_publier_sans_description(): void
    {
        $f = Formation::create(['categorie_id' => $this->categorie->id, 'titre' => 'Vide', 'slug' => 'vide']);

        $this->actingAs($this->userWithRole('gestionnaire'))
            ->patch("/admin/formations/{$f->id}/statut", ['statut' => 'publiee'])
            ->assertSessionHasErrors('statut');

        $this->assertSame('brouillon', $f->fresh()->statut);
    }

    public function test_publication_puis_visible_au_public_puis_archivage(): void
    {
        $f = Formation::create(['categorie_id' => $this->categorie->id, 'titre' => 'Complete', 'slug' => 'complete', 'description' => 'Texte', 'duree_heures' => 20]);
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->actingAs($gestionnaire)->patch("/admin/formations/{$f->id}/statut", ['statut' => 'publiee']);
        $this->assertSame('publiee', $f->fresh()->statut);
        $this->get('/formations/complete')->assertOk();

        $this->actingAs($gestionnaire)->patch("/admin/formations/{$f->id}/statut", ['statut' => 'archivee']);
        $this->get('/formations/complete')->assertNotFound();
    }

    public function test_modification_conserve_le_slug_et_accepte_un_cout_vide(): void
    {
        $f = Formation::create(['categorie_id' => $this->categorie->id, 'titre' => 'Ancien', 'slug' => 'ancien', 'cout' => 5000]);

        $this->actingAs($this->userWithRole('gestionnaire'))
            ->put("/admin/formations/{$f->id}", $this->donnees(['titre' => 'Nouveau titre', 'cout' => '']));

        $f->refresh();
        $this->assertSame('Nouveau titre', $f->titre);
        $this->assertSame('ancien', $f->slug);
        $this->assertNull($f->cout);
    }
}
