<?php

namespace Tests\Feature;

use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Document;
use App\Models\Formation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCandidatureTest extends TestCase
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

    private function userWithRole(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(['statut' => 'actif'] + $attrs);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function candidature(User $candidat, string $statut = 'soumise'): Candidature
    {
        return Candidature::create([
            'user_id' => $candidat->id, 'formation_id' => $this->formation->id, 'statut' => $statut,
            'numero_dossier' => 'CCTP-2026-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
            'motivation' => 'Motivation test', 'soumise_le' => now(),
        ]);
    }

    public function test_acces_refuse_aux_non_autorises(): void
    {
        $this->get('/admin/candidatures')->assertRedirect('/login');
        $this->actingAs($this->userWithRole('candidat'))->get('/admin/candidatures')->assertForbidden();
        $this->actingAs($this->userWithRole('formateur'))->get('/admin/candidatures')->assertForbidden();
    }

    public function test_la_liste_masque_les_brouillons(): void
    {
        $this->candidature($this->userWithRole('candidat', ['name' => 'Awa Soumise']));
        $this->candidature($this->userWithRole('candidat', ['name' => 'Brouillon Cache']), 'brouillon');

        $this->actingAs($this->userWithRole('gestionnaire'))->get('/admin/candidatures')
            ->assertOk()->assertSee('Awa Soumise')->assertDontSee('Brouillon Cache');
    }

    public function test_un_brouillon_n_est_pas_consultable_par_le_personnel(): void
    {
        $c = $this->candidature($this->userWithRole('candidat'), 'brouillon');

        $this->actingAs($this->userWithRole('gestionnaire'))->get("/admin/candidatures/{$c->id}")->assertNotFound();
    }

    public function test_filtre_par_statut(): void
    {
        $this->candidature($this->userWithRole('candidat', ['name' => 'Chloe Acceptee']), 'acceptee');
        $this->candidature($this->userWithRole('candidat', ['name' => 'Denis Soumis']), 'soumise');

        $this->actingAs($this->userWithRole('gestionnaire'))->get('/admin/candidatures?statut=acceptee')
            ->assertSee('Chloe Acceptee')->assertDontSee('Denis Soumis');
    }

    public function test_changement_de_statut_notifie_le_candidat_et_journalise(): void
    {
        $candidat = $this->userWithRole('candidat');
        $c = $this->candidature($candidat);
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->actingAs($gestionnaire)->patch("/admin/candidatures/{$c->id}/statut", ['statut' => 'en_examen'])
            ->assertSessionHasNoErrors();

        $this->assertSame('en_examen', $c->fresh()->statut);
        $this->assertSame(1, $candidat->notifications()->count());
        $this->assertStringContainsString('Formation test', $candidat->notifications()->first()->data['message']);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $gestionnaire->id, 'objet_type' => 'Candidature', 'objet_id' => $c->id]);
    }

    public function test_transition_interdite_refusee(): void
    {
        $c = $this->candidature($this->userWithRole('candidat'), 'soumise');

        $this->actingAs($this->userWithRole('gestionnaire'))->patch("/admin/candidatures/{$c->id}/statut", ['statut' => 'acceptee'])
            ->assertSessionHasErrors('statut');

        $this->assertSame('soumise', $c->fresh()->statut);
    }

    public function test_un_dossier_refuse_ne_peut_plus_changer(): void
    {
        $c = $this->candidature($this->userWithRole('candidat'), 'refusee');

        $this->actingAs($this->userWithRole('gestionnaire'))->patch("/admin/candidatures/{$c->id}/statut", ['statut' => 'acceptee'])
            ->assertSessionHasErrors('statut');
    }

    public function test_le_complement_exige_un_message_puis_le_candidat_le_voit_et_peut_modifier(): void
    {
        $candidat = $this->userWithRole('candidat');
        $c = $this->candidature($candidat, 'en_examen');
        $gestionnaire = $this->userWithRole('gestionnaire');

        $this->actingAs($gestionnaire)->patch("/admin/candidatures/{$c->id}/statut", ['statut' => 'complement'])
            ->assertSessionHasErrors('message_complement');

        $this->actingAs($gestionnaire)->patch("/admin/candidatures/{$c->id}/statut", [
            'statut' => 'complement', 'message_complement' => 'Merci de fournir un diplome lisible',
        ])->assertSessionHasNoErrors();

        $this->actingAs($candidat)->get("/candidatures/{$c->id}")->assertOk()->assertSee('Merci de fournir un diplome lisible');

        $this->actingAs($candidat)->post("/candidatures/{$c->id}/documents", [
            'type' => 'diplome', 'fichier' => UploadedFile::fake()->create('d.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
    }

    public function test_les_observations_internes_restent_invisibles_du_candidat(): void
    {
        $candidat = $this->userWithRole('candidat');
        $c = $this->candidature($candidat);

        $this->actingAs($this->userWithRole('gestionnaire'))
            ->put("/admin/candidatures/{$c->id}/observations", ['observations_internes' => 'NOTE INTERNE CONFIDENTIELLE']);

        $this->assertSame('NOTE INTERNE CONFIDENTIELLE', $c->fresh()->observations_internes);
        $this->actingAs($candidat)->get("/candidatures/{$c->id}")->assertOk()->assertDontSee('NOTE INTERNE CONFIDENTIELLE');
    }

    public function test_le_personnel_peut_telecharger_une_piece(): void
    {
        $candidat = $this->userWithRole('candidat');
        $c = $this->candidature($candidat);
        Storage::disk('local')->put('candidatures/'.$c->id.'/x.pdf', 'contenu');
        $document = Document::create([
            'candidature_id' => $c->id, 'type' => 'cv', 'nom_original' => 'cv.pdf',
            'chemin_prive' => 'candidatures/'.$c->id.'/x.pdf', 'mime' => 'application/pdf',
            'taille_octets' => 7, 'hash_sha256' => str_repeat('a', 64),
        ]);

        $this->actingAs($this->userWithRole('gestionnaire'))->get("/candidatures/{$c->id}/documents/{$document->id}")->assertOk();
        $this->actingAs($this->userWithRole('formateur'))->get("/candidatures/{$c->id}/documents/{$document->id}")->assertForbidden();
    }
}
