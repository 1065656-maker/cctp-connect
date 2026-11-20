<?php

namespace Tests\Feature;

use App\Models\Actualite;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActualiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
    }

    private function utilisateur(string $role): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function publication(string $titre, array $extra = []): Actualite
    {
        return Actualite::create(array_merge([
            'auteur_id' => $this->utilisateur('admin')->id, 'titre' => $titre, 'slug' => \Illuminate\Support\Str::slug($titre),
            'type' => 'actualite', 'contenu' => 'Contenu', 'statut' => 'publiee', 'publiee_le' => now(),
        ], $extra));
    }

    public function test_controle_d_acces_de_l_administration(): void
    {
        $this->get('/admin/actualites')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/admin/actualites')->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->get('/admin/actualites')->assertForbidden();
        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/actualites')->assertOk();
    }

    public function test_creation_en_brouillon_puis_publication(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post('/admin/actualites', ['titre' => 'Ouverture des inscriptions', 'type' => 'actualite', 'contenu' => 'Texte'])
            ->assertSessionHasNoErrors();
        $a = Actualite::first();
        $this->assertSame('brouillon', $a->statut);
        $this->assertSame('ouverture-des-inscriptions', $a->slug);
        $this->get('/actualites/'.$a->slug)->assertNotFound();

        $this->actingAs($gestionnaire)->patch("/admin/actualites/{$a->id}/statut", ['statut' => 'publiee']);
        $this->assertNotNull($a->fresh()->publiee_le);
        $this->get('/actualites/'.$a->slug)->assertOk()->assertSee('Ouverture des inscriptions');
        $this->assertDatabaseHas('logs_activites', ['user_id' => $gestionnaire->id, 'objet_type' => 'Actualite']);
    }

    public function test_un_evenement_exige_une_date(): void
    {
        $this->actingAs($this->utilisateur('gestionnaire'))
            ->post('/admin/actualites', ['titre' => 'Conf', 'type' => 'conference', 'contenu' => 'Texte'])
            ->assertSessionHasErrors('date_evenement');
        $this->assertSame(0, Actualite::count());
    }

    public function test_la_liste_publique_n_affiche_que_les_publications_publiees_et_filtre_par_type(): void
    {
        $this->publication('Publiee une');
        $this->publication('Brouillon cache', ['statut' => 'brouillon']);
        $this->publication('Archivee vieille', ['statut' => 'archivee']);
        $this->publication('Atelier pratique', ['type' => 'atelier', 'date_evenement' => now()->addDays(3)]);

        $this->get('/actualites')->assertOk()->assertSee('Publiee une')->assertDontSee('Brouillon cache')->assertDontSee('Archivee vieille');
        $this->get('/actualites?type=atelier')->assertSee('Atelier pratique')->assertDontSee('Publiee une');
    }

    public function test_le_contenu_est_echappe(): void
    {
        $a = $this->publication('Titre piege', ['contenu' => '<script>alert(1)</script>']);

        $this->get('/actualites/'.$a->slug)->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_televersement_d_image_valide_et_refus_des_formats_dangereux(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post('/admin/actualites', [
            'titre' => 'Avec image', 'type' => 'actualite', 'contenu' => 'Texte',
            'image' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists(Actualite::first()->image);

        foreach (['logo.svg' => 'image/svg+xml', 'shell.php' => 'text/x-php'] as $nom => $mime) {
            $this->actingAs($gestionnaire)->post('/admin/actualites', [
                'titre' => 'Piege '.$nom, 'type' => 'actualite', 'contenu' => 'Texte',
                'image' => UploadedFile::fake()->create($nom, 5, $mime),
            ])->assertSessionHasErrors('image');
        }
        $this->assertSame(1, Actualite::count());
    }

    public function test_remplacer_l_image_supprime_l_ancienne(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/actualites', [
            'titre' => 'Image', 'type' => 'actualite', 'contenu' => 'Texte', 'image' => UploadedFile::fake()->create('a.png', 10, 'image/png'),
        ]);
        $a = Actualite::first();
        $ancienne = $a->image;

        $this->actingAs($gestionnaire)->put("/admin/actualites/{$a->id}", [
            'titre' => 'Image', 'type' => 'actualite', 'contenu' => 'Texte', 'image' => UploadedFile::fake()->create('b.png', 10, 'image/png'),
        ])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($ancienne);
        Storage::disk('public')->assertExists($a->fresh()->image);
    }

    public function test_le_calendrier_affiche_les_evenements_publies_a_venir(): void
    {
        $this->publication('Conference ouverte', ['type' => 'conference', 'date_evenement' => now()->addDays(7)]);
        $this->publication('Conference passee', ['type' => 'conference', 'date_evenement' => now()->subDays(7)]);
        $this->publication('Conference brouillon', ['type' => 'conference', 'date_evenement' => now()->addDays(8), 'statut' => 'brouillon']);

        $this->get('/calendrier')->assertOk()->assertSee('Conference ouverte')->assertDontSee('Conference passee')->assertDontSee('Conference brouillon');
    }

    public function test_l_accueil_affiche_les_dernieres_actualites(): void
    {
        $this->publication('Nouvelle importante');

        $this->get('/')->assertOk()->assertSee('Nouvelle importante');
    }
}
