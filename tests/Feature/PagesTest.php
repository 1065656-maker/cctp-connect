<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\MessageContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_accueil_s_affiche_avec_les_categories(): void
    {
        Categorie::create(['nom' => 'Cybersecurite', 'slug' => 'cybersecurite']);

        $this->get('/')->assertOk()->assertSee('Découvrir nos formations')->assertSee('Cybersecurite');
    }

    public function test_apropos_indique_les_contenus_manquants(): void
    {
        $this->get('/a-propos')->assertOk()->assertSee('Contenu à fournir par le CCTP');
    }

    public function test_contact_n_invente_aucune_coordonnee(): void
    {
        $this->get('/contact')->assertOk()->assertSee('À confirmer par le CCTP');
    }

    public function test_un_message_valide_est_enregistre(): void
    {
        $this->post('/contact', [
            'nom' => 'Awa Diop', 'email' => 'awa@example.com',
            'sujet' => 'Question', 'message' => 'Bonjour, je souhaite des informations.',
        ])->assertRedirect('/contact')->assertSessionHas('succes');

        $this->assertDatabaseHas('messages_contact', ['email' => 'awa@example.com']);
    }

    public function test_un_message_invalide_est_refuse(): void
    {
        $this->post('/contact', ['nom' => '', 'email' => 'pas-un-email', 'sujet' => '', 'message' => 'court'])
            ->assertSessionHasErrors(['nom', 'email', 'sujet', 'message']);

        $this->assertSame(0, MessageContact::count());
    }

    public function test_le_champ_piege_bloque_les_robots(): void
    {
        $this->post('/contact', [
            'nom' => 'Robot', 'email' => 'bot@example.com', 'sujet' => 'Spam',
            'message' => 'Message de spam assez long.', 'site_web' => 'http://spam.example',
        ]);

        $this->assertSame(0, MessageContact::count());
    }

    public function test_le_formulaire_est_limite_en_frequence(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', ['nom' => 'A', 'email' => 'a@example.com', 'sujet' => 'S', 'message' => 'Message assez long.']);
        }

        $this->post('/contact', ['nom' => 'A', 'email' => 'a@example.com', 'sujet' => 'S', 'message' => 'Message assez long.'])
            ->assertStatus(429);
    }
}
