<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Formateur;
use App\Models\Formation;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\CategorieSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogueAmelioreTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $info;
    private Categorie $management;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->info = Categorie::create(['nom' => 'Informatique', 'slug' => 'informatique']);
        $this->management = Categorie::create(['nom' => 'Management', 'slug' => 'management']);
    }

    private function formation(string $titre, array $extra = []): Formation
    {
        return Formation::create(array_merge([
            'categorie_id' => $this->info->id, 'titre' => $titre, 'slug' => Str::slug($titre),
            'statut' => 'publiee', 'description' => 'Texte', 'duree_heures' => 30,
        ], $extra));
    }

    private function sessionOuverte(Formation $f, array $extra = []): SessionFormation
    {
        return SessionFormation::create(array_merge([
            'formation_id' => $f->id, 'capacite_max' => 10, 'statut' => 'ouverte',
            'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(10)->addHours(3),
        ], $extra));
    }

    public function test_filtre_par_niveau(): void
    {
        $this->formation('Initiation debutant', ['niveau' => 'debutant']);
        $this->formation('Expertise avancee', ['niveau' => 'avance']);

        $this->get('/formations?niveau=debutant')->assertSee('Initiation debutant')->assertDontSee('Expertise avancee');
        $this->get('/formations?niveau=avance')->assertSee('Expertise avancee')->assertDontSee('Initiation debutant');
    }

    public function test_filtre_par_modalite(): void
    {
        $this->formation('Cours en salle', ['modalite' => 'presentiel']);
        $this->formation('Cours en ligne', ['modalite' => 'distance']);

        $this->get('/formations?modalite=distance')->assertSee('Cours en ligne')->assertDontSee('Cours en salle');
    }

    public function test_filtres_combines(): void
    {
        $this->formation('Cible exacte', ['niveau' => 'debutant', 'modalite' => 'distance', 'public_cible' => 'professionnels']);
        $this->formation('Mauvais niveau', ['niveau' => 'avance', 'modalite' => 'distance', 'public_cible' => 'professionnels']);
        $this->formation('Mauvaise categorie', ['categorie_id' => $this->management->id, 'niveau' => 'debutant', 'modalite' => 'distance', 'public_cible' => 'professionnels']);

        $this->get('/formations?categorie=informatique&niveau=debutant&modalite=distance&public=professionnels')
            ->assertSee('Cible exacte')->assertDontSee('Mauvais niveau')->assertDontSee('Mauvaise categorie');
    }

    public function test_une_valeur_de_filtre_inconnue_est_ignoree_sans_erreur(): void
    {
        $this->formation('Visible partout');

        $this->get('/formations?niveau=nimporte-quoi&modalite=%3Cscript%3E&duree=zzz')->assertOk()->assertSee('Visible partout');
    }

    public function test_les_formations_a_la_une_ne_s_affichent_que_sans_filtre_et_si_publiees(): void
    {
        $this->formation('Vedette publiee', ['mise_en_avant' => true]);
        $this->formation('Vedette brouillon', ['mise_en_avant' => true, 'statut' => 'brouillon']);
        $this->formation('Ordinaire');

        $this->get('/formations')->assertOk()->assertSee('Formations à la une')->assertSee('Vedette publiee')->assertDontSee('Vedette brouillon');
        $this->get('/formations?q=Ordinaire')->assertDontSee('Formations à la une');
    }

    public function test_la_carte_affiche_la_prochaine_session_ou_son_absence(): void
    {
        $avec = $this->formation('Avec session');
        $this->formation('Sans session');
        $this->sessionOuverte($avec, ['date_debut' => now()->addDays(20)->setTime(9, 0), 'date_fin' => now()->addDays(20)->setTime(12, 0)]);
        $this->sessionOuverte($avec, ['date_debut' => now()->addDays(5)->setTime(9, 0), 'date_fin' => now()->addDays(5)->setTime(12, 0)]);
        $this->sessionOuverte($avec, ['statut' => 'planifiee', 'date_debut' => now()->addDays(2), 'date_fin' => now()->addDays(2)->addHours(3)]);

        $reponse = $this->get('/formations')->assertOk();
        $reponse->assertSee('Prochaine session : '.now()->addDays(5)->format('d/m/Y')); // la plus proche, pas la planifiee
        $reponse->assertDontSee(now()->addDays(2)->format('d/m/Y'));
        $reponse->assertSee('Aucune session ouverte pour le moment');
    }

    public function test_la_fiche_affiche_niveau_formateur_places_et_deux_boutons_de_candidature(): void
    {
        $f = $this->formation('Fiche complete', ['niveau' => 'intermediaire', 'modalite' => 'hybride']);
        $formateur = Formateur::create(['user_id' => User::factory()->create(['name' => 'Awa Diop', 'statut' => 'actif'])->id]);
        $this->sessionOuverte($f, ['formateur_id' => $formateur->id, 'capacite_max' => 8]);

        $html = $this->actingAs(User::factory()->create(['statut' => 'actif']))->get('/formations/fiche-complete')
            ->assertOk()->assertSee('Intermédiaire')->assertSee('Hybride')->assertSee('Formateur : Awa Diop')
            ->assertSee('8 place(s) restante(s) sur 8')->getContent();

        $this->assertGreaterThanOrEqual(2, substr_count($html, 'Candidater à cette formation'));
    }

    public function test_l_administration_gere_le_niveau_et_la_mise_en_avant(): void
    {
        $this->seed(RoleSeeder::class);
        $gestionnaire = User::factory()->create(['statut' => 'actif']);
        $gestionnaire->roles()->attach(Role::where('code', 'gestionnaire')->value('id'));
        $donnees = ['categorie_id' => $this->info->id, 'titre' => 'Nouvelle formation', 'public_cible' => 'tous', 'duree_heures' => 20];

        $this->actingAs($gestionnaire)->post('/admin/formations', $donnees + ['niveau' => 'avance', 'mise_en_avant' => '1'])->assertSessionHasNoErrors();
        $f = Formation::first();
        $this->assertSame('avance', $f->niveau);
        $this->assertTrue($f->mise_en_avant);

        // Case décochée : le navigateur n'envoie rien, la valeur repasse à faux
        $this->actingAs($gestionnaire)->put("/admin/formations/{$f->id}", $donnees + ['niveau' => 'avance'])->assertSessionHasNoErrors();
        $this->assertFalse($f->fresh()->mise_en_avant);

        $this->actingAs($gestionnaire)->post('/admin/formations', ['titre' => 'Autre'] + $donnees + ['niveau' => 'expert'])->assertSessionHasErrors('niveau');
    }

    public function test_les_dix_huit_domaines_sont_crees_et_les_anciens_inutilises_retires_sans_casser_les_donnees(): void
    {
        $inutilisee = Categorie::create(['nom' => 'Gestion et management', 'slug' => 'gestion-et-management']);
        $utilisee = Categorie::create(['nom' => 'Comptabilité et finance', 'slug' => 'comptabilite-et-finance']);
        $this->formation('Rattachee a une ancienne', ['categorie_id' => $utilisee->id]);

        $this->seed(CategorieSeeder::class);

        foreach (CategorieSeeder::NOMS as $nom) {
            $this->assertDatabaseHas('categories', ['slug' => Str::slug($nom), 'nom' => $nom]);
        }
        $this->assertCount(18, CategorieSeeder::NOMS);
        $this->assertDatabaseMissing('categories', ['id' => $inutilisee->id]);
        $this->assertDatabaseHas('categories', ['id' => $utilisee->id]); // encore utilisée : conservée
        $this->assertSame(1, Formation::where('titre', 'Rattachee a une ancienne')->count());

        $this->seed(CategorieSeeder::class); // relançable sans doublon
        $this->assertSame(1, Categorie::where('slug', 'management-et-leadership')->count());
    }

    public function test_une_categorie_renommee_garde_ses_formations(): void
    {
        $bureautique = Categorie::create(['nom' => 'Bureautique', 'slug' => 'bureautique']);
        $this->formation('Excel avance', ['categorie_id' => $bureautique->id]);

        $this->seed(CategorieSeeder::class);

        $this->assertDatabaseHas('categories', ['id' => $bureautique->id, 'slug' => 'bureautique-et-outils-professionnels', 'nom' => 'Bureautique et outils professionnels']);
        $this->assertDatabaseMissing('categories', ['slug' => 'bureautique']);
        $this->assertSame($bureautique->id, Formation::where('titre', 'Excel avance')->value('categorie_id'));
    }
}
