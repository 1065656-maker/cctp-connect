<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\DocumentPublic;
use App\Models\Formation;
use App\Models\Parametre;
use App\Models\Partenaire;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContenusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
        config(['cctp.presentation' => null, 'cctp.contact' => ['adresse' => null, 'telephone' => null, 'email' => null, 'horaires' => null],
            'cctp.a_propos' => ['historique' => null, 'missions' => null, 'vision' => null, 'objectifs' => null, 'domaines' => null, 'infrastructures' => null, 'equipe' => null]]);
    }

    private function utilisateur(string $role): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function donneesContenu(array $extra = []): array
    {
        return array_merge([
            'cctp__presentation' => 'Le CCTP forme les etudiants et les professionnels.',
            'cctp__contact__adresse' => '12 avenue de Test, Ville Exemple',
            'cctp__contact__telephone' => '+221 33 000 00 00',
            'cctp__contact__email' => 'contact@cctp.test',
            'cctp__contact__horaires' => 'Du lundi au vendredi, 8h-17h',
            'cctp__a_propos__historique' => 'Historique saisi par le Centre.',
        ], $extra);
    }

    // ---------------- Informations du Centre ----------------

    public function test_controle_d_acces_aux_informations_du_centre(): void
    {
        $this->get('/admin/contenus')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/admin/contenus')->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->put('/admin/contenus', $this->donneesContenu())->assertForbidden();
        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/contenus')->assertOk()->assertSee('Informations du Centre');
    }

    public function test_les_informations_saisies_apparaissent_sur_tout_le_site(): void
    {
        $this->actingAs($this->utilisateur('gestionnaire'))->put('/admin/contenus', $this->donneesContenu())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('parametres', ['cle' => 'cctp.contact.adresse', 'valeur' => '12 avenue de Test, Ville Exemple']);
        $this->get('/a-propos')->assertSee('Historique saisi par le Centre.');
        $this->get('/contact')->assertSee('12 avenue de Test, Ville Exemple')->assertSee('+221 33 000 00 00')->assertSee('contact@cctp.test');
        $this->get('/')->assertSee('Le CCTP forme les etudiants et les professionnels.')->assertSee('contact@cctp.test');
    }

    public function test_un_champ_vide_affiche_a_confirmer(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->put('/admin/contenus', $this->donneesContenu());
        $this->get('/contact')->assertSee('12 avenue de Test');

        $this->actingAs($gestionnaire)->put('/admin/contenus', $this->donneesContenu(['cctp__contact__adresse' => '']));

        $this->get('/contact')->assertDontSee('12 avenue de Test')->assertSee('À confirmer par le CCTP');
    }

    public function test_validation_des_informations(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->put('/admin/contenus', $this->donneesContenu(['cctp__contact__email' => 'pas-un-email']))->assertSessionHasErrors('cctp__contact__email');
        $this->actingAs($gestionnaire)->put('/admin/contenus', $this->donneesContenu(['cctp__contact__telephone' => str_repeat('1', 101)]))->assertSessionHasErrors('cctp__contact__telephone');
        $this->actingAs($gestionnaire)->put('/admin/contenus', $this->donneesContenu(['cctp__a_propos__historique' => str_repeat('a', 5001)]))->assertSessionHasErrors('cctp__a_propos__historique');
        $this->assertSame(0, Parametre::count());
    }

    public function test_les_valeurs_enregistrees_sont_reappliquees_a_chaque_demarrage(): void
    {
        $this->actingAs($this->utilisateur('gestionnaire'))->put('/admin/contenus', $this->donneesContenu());

        config(['cctp.contact.email' => null, 'cctp.presentation' => null]); // comme au début d'une nouvelle requête
        Parametre::appliquer();

        $this->assertSame('contact@cctp.test', config('cctp.contact.email'));
        $this->assertSame('Le CCTP forme les etudiants et les professionnels.', config('cctp.presentation'));
    }

    public function test_seules_les_cles_autorisees_sont_appliquees(): void
    {
        Parametre::enregistrer('app.name', 'Piratage');
        Parametre::enregistrer('database.default', 'autre');
        $nom = config('app.name');

        Parametre::appliquer();

        $this->assertSame($nom, config('app.name'));
        $this->assertNotSame('autre', config('database.default'));
    }

    public function test_le_contenu_saisi_est_echappe_et_la_modification_journalisee(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->put('/admin/contenus', $this->donneesContenu(['cctp__a_propos__historique' => '<script>alert(1)</script>']));

        $this->get('/a-propos')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $gestionnaire->id, 'action' => 'contenu.informations_modifiees']);
    }

    // ---------------- Partenaires ----------------

    public function test_ajout_d_un_partenaire_avec_logo_visible_sur_l_accueil(): void
    {
        $this->assertStringNotContainsString('Partenaires institutionnels', $this->get('/')->getContent());

        $this->actingAs($this->utilisateur('gestionnaire'))->post('/admin/partenaires', [
            'nom' => 'Universite Exemple', 'url' => 'https://exemple.sn', 'ordre' => 1,
            'logo' => UploadedFile::fake()->create('logo.png', 50, 'image/png'),
        ])->assertSessionHasNoErrors();

        $p = Partenaire::first();
        Storage::disk('public')->assertExists($p->logo);
        $this->get('/')->assertSee('Partenaires institutionnels')->assertSee('Universite Exemple')->assertSee('https://exemple.sn', false);
    }

    public function test_urls_et_logos_dangereux_refuses(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        foreach (['javascript:alert(1)', 'ftp://exemple.sn', 'pas une url'] as $url) {
            $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'X', 'url' => $url])->assertSessionHasErrors('url');
        }
        $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'X', 'logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('logo');
        $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'X', 'logo' => UploadedFile::fake()->create('logo.png', 2000, 'image/png')])->assertSessionHasErrors('logo');
        $this->assertSame(0, Partenaire::count());
    }

    public function test_un_partenaire_masque_n_apparait_pas_et_l_ordre_vide_vaut_zero(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'Visible SA', 'ordre' => ''])->assertSessionHasNoErrors();
        $visible = Partenaire::first();
        $this->assertSame(0, $visible->ordre);

        $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'Cache SA']);
        Partenaire::where('nom', 'Cache SA')->update(['actif' => false]);

        $this->get('/')->assertSee('Visible SA')->assertDontSee('Cache SA');
    }

    public function test_modification_remplacement_et_suppression_du_logo(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'A', 'logo' => UploadedFile::fake()->create('a.png', 20, 'image/png')]);
        $p = Partenaire::first();
        $ancien = $p->logo;

        $this->actingAs($gestionnaire)->put("/admin/partenaires/{$p->id}", ['nom' => 'A', 'logo' => UploadedFile::fake()->create('b.png', 20, 'image/png'), 'actif' => '1'])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($ancien);
        Storage::disk('public')->assertExists($p->fresh()->logo);

        $this->actingAs($gestionnaire)->put("/admin/partenaires/{$p->id}", ['nom' => 'A', 'supprimer_logo' => '1', 'actif' => '1']);
        $this->assertNull($p->fresh()->logo);

        $this->actingAs($gestionnaire)->post('/admin/partenaires', ['nom' => 'B', 'logo' => UploadedFile::fake()->create('c.png', 20, 'image/png')]);
        $b = Partenaire::where('nom', 'B')->first();
        $this->actingAs($gestionnaire)->delete("/admin/partenaires/{$b->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($b->logo);
        $this->assertNull(Partenaire::find($b->id));
    }

    public function test_acces_a_la_gestion_des_partenaires(): void
    {
        $this->get('/admin/partenaires')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/admin/partenaires')->assertForbidden();
        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/partenaires')->assertOk();
    }

    // ---------------- Documents à télécharger ----------------

    private function pdf(string $nom = 'brochure.pdf', int $ko = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nom, $ko, 'application/pdf');
    }

    public function test_publication_et_telechargement_d_un_document(): void
    {
        $this->actingAs($this->utilisateur('gestionnaire'))->post('/admin/documents', ['titre' => 'Brochure 2027', 'description' => 'Presentation des formations', 'fichier' => $this->pdf()])
            ->assertSessionHasNoErrors();

        $doc = DocumentPublic::first();
        Storage::disk('local')->assertExists($doc->chemin);          // espace privé
        Storage::disk('public')->assertMissing($doc->chemin);
        $this->assertStringNotContainsString('brochure', $doc->chemin); // nom aléatoire

        auth()->logout();
        $this->get('/documents')->assertOk()->assertSee('Brochure 2027')->assertSee('Presentation des formations');
        $this->get("/documents/{$doc->id}/telecharger")->assertOk()->assertDownload('brochure.pdf');
    }

    public function test_formats_et_tailles_interdits_pour_les_documents(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        foreach (['virus.exe' => 'application/x-msdownload', 'script.php' => 'text/x-php', 'page.html' => 'text/html'] as $nom => $mime) {
            $this->actingAs($gestionnaire)->post('/admin/documents', ['titre' => 'X', 'fichier' => UploadedFile::fake()->create($nom, 10, $mime)])->assertSessionHasErrors('fichier');
        }
        $this->actingAs($gestionnaire)->post('/admin/documents', ['titre' => 'X', 'fichier' => $this->pdf('gros.pdf', 9000)])->assertSessionHasErrors('fichier');
        $this->actingAs($gestionnaire)->post('/admin/documents', ['titre' => 'X'])->assertSessionHasErrors('fichier');
        $this->assertSame(0, DocumentPublic::count());
    }

    public function test_un_document_masque_n_est_ni_liste_ni_telechargeable(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/documents', ['titre' => 'Document prive', 'fichier' => $this->pdf()]);
        $doc = DocumentPublic::first();

        $this->actingAs($gestionnaire)->put("/admin/documents/{$doc->id}", ['titre' => 'Document prive']); // case « visible » décochée
        $this->assertFalse($doc->fresh()->actif);

        auth()->logout();
        $this->get('/documents')->assertDontSee('Document prive');
        $this->get("/documents/{$doc->id}/telecharger")->assertNotFound();
    }

    public function test_le_lien_du_pied_de_page_n_apparait_que_s_il_existe_des_documents(): void
    {
        $this->assertStringNotContainsString('Documents à télécharger', $this->get('/')->getContent());

        $this->actingAs($this->utilisateur('gestionnaire'))->post('/admin/documents', ['titre' => 'Doc', 'fichier' => $this->pdf()]);
        auth()->logout();

        $this->get('/')->assertSee(route('documents.index'), false);
    }

    public function test_suppression_d_un_document_et_controle_d_acces(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/documents', ['titre' => 'Doc', 'fichier' => $this->pdf()]);
        $doc = DocumentPublic::first();

        $this->actingAs($this->utilisateur('candidat'))->get('/admin/documents')->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->delete("/admin/documents/{$doc->id}")->assertForbidden();

        $this->actingAs($gestionnaire)->delete("/admin/documents/{$doc->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($doc->chemin);
        $this->assertSame(0, DocumentPublic::count());
    }

    // ---------------- Image des formations ----------------

    private function donneesFormation(array $extra = []): array
    {
        $categorie = Categorie::firstOrCreate(['slug' => 'info'], ['nom' => 'Info']);

        return array_merge(['categorie_id' => $categorie->id, 'titre' => 'Formation illustree', 'public_cible' => 'tous', 'duree_heures' => 20, 'description' => 'Texte'], $extra);
    }

    public function test_une_formation_peut_avoir_une_image_affichee_sur_la_carte_et_la_fiche(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['image' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg')]))
            ->assertSessionHasNoErrors();
        $f = Formation::first();
        $f->update(['statut' => 'publiee']);
        Storage::disk('public')->assertExists($f->image);

        $balise = '<img src="'.$f->urlImage().'"';
        auth()->logout();
        $this->get('/formations')->assertSee($balise, false);
        $this->get("/formations/{$f->slug}")->assertSee($balise, false);
    }

    public function test_sans_image_aucune_balise_image_n_est_ajoutee(): void
    {
        $this->actingAs($this->utilisateur('gestionnaire'))->post('/admin/formations', $this->donneesFormation())->assertSessionHasNoErrors();
        $f = Formation::first();
        $f->update(['statut' => 'publiee']);
        auth()->logout();

        $this->assertNull($f->image);
        $this->assertStringNotContainsString('<img src="/storage/formations', $this->get('/formations')->getContent());
    }

    public function test_images_de_formation_dangereuses_ou_trop_lourdes_refusees(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        foreach (['logo.svg' => 'image/svg+xml', 'shell.php' => 'text/x-php'] as $nom => $mime) {
            $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['image' => UploadedFile::fake()->create($nom, 5, $mime)]))->assertSessionHasErrors('image');
        }
        $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['image' => UploadedFile::fake()->create('grosse.png', 3000, 'image/png')]))->assertSessionHasErrors('image');
        $this->assertSame(0, Formation::count());
    }

    public function test_remplacer_conserver_ou_supprimer_l_image(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');
        $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['image' => UploadedFile::fake()->create('a.png', 20, 'image/png')]));
        $f = Formation::first();
        $ancienne = $f->image;

        // Modification sans nouveau fichier : l'image est conservée
        $this->actingAs($gestionnaire)->put("/admin/formations/{$f->id}", $this->donneesFormation(['titre' => 'Nouveau titre']))->assertSessionHasNoErrors();
        $this->assertSame($ancienne, $f->fresh()->image);

        // Remplacement : l'ancien fichier est supprimé
        $this->actingAs($gestionnaire)->put("/admin/formations/{$f->id}", $this->donneesFormation(['image' => UploadedFile::fake()->create('b.png', 20, 'image/png')]));
        Storage::disk('public')->assertMissing($ancienne);
        $nouvelle = $f->fresh()->image;
        Storage::disk('public')->assertExists($nouvelle);

        // Suppression demandée
        $this->actingAs($gestionnaire)->put("/admin/formations/{$f->id}", $this->donneesFormation(['supprimer_image' => '1']));
        $this->assertNull($f->fresh()->image);
        Storage::disk('public')->assertMissing($nouvelle);
    }
}
