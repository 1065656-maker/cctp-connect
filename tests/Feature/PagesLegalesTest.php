<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesLegalesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['legal' => [
            'valide' => false,
            'editeur' => ['nom' => null, 'adresse' => null, 'email' => null, 'telephone' => null],
            'directeur_publication' => null, 'hebergeur' => ['nom' => null, 'adresse' => null],
            'responsable_traitement' => null, 'contact_donnees' => null, 'duree_conservation' => null,
            'reglementation' => null, 'autorite_controle' => null,
        ], 'cctp.contact' => ['adresse' => null, 'telephone' => null, 'email' => null, 'horaires' => null]]);
    }

    public function test_les_pages_sont_publiques_et_n_inventent_rien(): void
    {
        $this->get('/mentions-legales')->assertOk()->assertSee('Mentions légales')->assertSee('À confirmer par le CCTP')
            ->assertSee('pas encore été validé par le service juridique');
        $this->get('/confidentialite')->assertOk()->assertSee('Politique de confidentialité')->assertSee('À confirmer par le CCTP');
    }

    public function test_les_informations_fournies_par_le_centre_sont_affichees_et_le_bandeau_disparait_une_fois_valide(): void
    {
        config(['legal.hebergeur.nom' => 'Hebergeur Exemple', 'legal.contact_donnees' => 'donnees@cctp.test', 'legal.duree_conservation' => 'Cinq ans apres la fin de la formation', 'legal.valide' => true]);

        $this->get('/mentions-legales')->assertSee('Hebergeur Exemple')->assertDontSee('pas encore été validé');
        $this->get('/confidentialite')->assertSee('donnees@cctp.test')->assertSee('Cinq ans apres la fin de la formation')->assertDontSee('pas encore été validé');
    }

    public function test_le_contenu_saisi_est_echappe(): void
    {
        config(['legal.hebergeur.nom' => '<script>alert(1)</script>']);

        $this->get('/mentions-legales')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_la_politique_decrit_les_donnees_reellement_collectees_et_les_droits(): void
    {
        $this->get('/confidentialite')->assertOk()
            ->assertSee('pièces justificatives')->assertSee('anonymisé')->assertSee('personnel habilité')->assertSee('nom masqué');
    }

    public function test_les_liens_apparaissent_dans_le_pied_de_page_et_sur_l_inscription(): void
    {
        $this->get('/')->assertOk()->assertSee(route('legal.mentions'), false)->assertSee(route('legal.confidentialite'), false);
        $this->get('/register')->assertOk()->assertSee(route('legal.confidentialite'), false)->assertSee('politique de confidentialité');
    }
}
