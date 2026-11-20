<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Formation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $info;
    private Categorie $gestion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->info = Categorie::create(['nom' => 'Informatique', 'slug' => 'informatique']);
        $this->gestion = Categorie::create(['nom' => 'Gestion', 'slug' => 'gestion']);
    }

    private function formation(string $titre, Categorie $cat, array $extra = []): Formation
    {
        return Formation::create(array_merge([
            'categorie_id' => $cat->id,
            'titre' => $titre,
            'slug' => \Illuminate\Support\Str::slug($titre),
            'statut' => 'publiee',
            'duree_heures' => 30,
        ], $extra));
    }

    public function test_seules_les_formations_publiees_sont_listees(): void
    {
        $this->formation('Alpha visible', $this->info);
        $this->formation('Beta cachee', $this->info, ['statut' => 'brouillon']);

        $this->get('/formations')->assertOk()->assertSee('Alpha visible')->assertDontSee('Beta cachee');
    }

    public function test_une_formation_en_brouillon_donne_404(): void
    {
        $f = $this->formation('Secrete', $this->info, ['statut' => 'brouillon']);

        $this->get('/formations/'.$f->slug)->assertNotFound();
    }

    public function test_la_fiche_d_une_formation_publiee_s_affiche(): void
    {
        $f = $this->formation('Visible', $this->info, ['programme' => 'Module un']);

        $this->get('/formations/'.$f->slug)->assertOk()->assertSee('Visible')->assertSee('Module un');
    }

    public function test_le_cout_non_confirme_n_est_pas_affiche(): void
    {
        $f = $this->formation('Sans prix', $this->info);

        $this->get('/formations/'.$f->slug)->assertOk()->assertDontSee('FCFA');
    }

    public function test_recherche_par_mot_cle(): void
    {
        $this->formation('Reseaux avances', $this->info);
        $this->formation('Comptabilite generale', $this->gestion);

        $this->get('/formations?q=Reseaux')->assertSee('Reseaux avances')->assertDontSee('Comptabilite generale');
    }

    public function test_filtre_par_categorie(): void
    {
        $this->formation('Programmation', $this->info);
        $this->formation('Management', $this->gestion);

        $this->get('/formations?categorie=gestion')->assertSee('Management')->assertDontSee('Programmation');
    }

    public function test_filtre_par_duree(): void
    {
        $this->formation('Courte une', $this->info, ['duree_heures' => 10]);
        $this->formation('Longue une', $this->info, ['duree_heures' => 100]);

        $this->get('/formations?duree=courte')->assertSee('Courte une')->assertDontSee('Longue une');
    }

    public function test_le_contenu_html_est_echappe(): void
    {
        $f = $this->formation('Titre', $this->info, ['description' => '<script>alert(1)</script>']);

        $this->get('/formations/'.$f->slug)->assertDontSee('<script>alert(1)</script>', false);
    }
}
