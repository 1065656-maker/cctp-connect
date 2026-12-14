<?php

namespace Tests\Feature;

use App\Models\DemandeEntreprise;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class EntrepriseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        config(['entreprises.services' => []]);
    }

    private function utilisateur(string $role): User
    {
        $user = User::factory()->create(['statut' => 'actif']);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function donnees(array $extra = []): array
    {
        return array_merge([
            'type_demande' => 'formation_sur_mesure', 'entreprise' => 'Societe Exemple', 'secteur' => 'Transport',
            'responsable' => 'Awa Diop', 'email' => 'awa@exemple.sn', 'telephone' => '+221 77 000 00 00',
            'domaine' => 'Cybersecurite', 'nombre_participants' => 12, 'objectifs' => 'Former nos equipes aux bonnes pratiques.',
            'modalite' => 'hybride', 'message' => 'Plutot en soiree.', 'consentement' => '1',
        ], $extra);
    }

    private function demande(array $extra = []): DemandeEntreprise
    {
        return DemandeEntreprise::create(array_merge([
            'type_demande' => 'devis', 'entreprise' => 'Entreprise A', 'secteur' => 'Banque', 'responsable' => 'Moussa Ba',
            'email' => 'moussa@exemple.sn', 'telephone' => '770000000', 'domaine' => 'Management', 'nombre_participants' => 5,
            'objectifs' => 'Objectifs de test', 'modalite' => 'a_definir', 'consentement_le' => now(), 'statut' => 'nouvelle',
            'reference' => 'DE-2026-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT),
        ], $extra));
    }

    public function test_la_page_affiche_le_formulaire_sans_inventer_de_services(): void
    {
        $this->get('/entreprises')->assertOk()
            ->assertSee("Nom de l'entreprise")->assertSee("Secteur d'activité")->assertSee('Nombre de participants')
            ->assertSee('Objectifs recherchés')->assertSee('Modalité souhaitée')
            ->assertSee('Description des services à fournir par le CCTP');
    }

    public function test_une_demande_valide_est_enregistree_avec_une_reference_et_le_consentement(): void
    {
        $this->post('/entreprises', $this->donnees())->assertRedirect('/entreprises')->assertSessionHas('reference');

        $demande = DemandeEntreprise::first();
        $this->assertMatchesRegularExpression('/^DE-\d{4}-\d{5}$/', $demande->reference);
        $this->assertSame('nouvelle', $demande->statut);
        $this->assertNotNull($demande->consentement_le);
        $this->assertSame(12, $demande->nombre_participants);
        $this->get('/entreprises')->assertSee($demande->reference);
    }

    public function test_les_donnees_invalides_sont_refusees(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // on teste la validation, pas la limite de fréquence

        $cas = [
            'entreprise' => '', 'email' => 'pas-un-email', 'telephone' => 'abc', 'nombre_participants' => 0,
            'objectifs' => 'court', 'modalite' => 'sur-la-lune', 'type_demande' => 'inconnu', 'consentement' => '',
        ];
        foreach ($cas as $champ => $valeur) {
            $this->post('/entreprises', $this->donnees([$champ => $valeur]))->assertSessionHasErrors($champ);
        }
        $this->post('/entreprises', $this->donnees(['nombre_participants' => 5000]))->assertSessionHasErrors('nombre_participants');
        $this->assertSame(0, DemandeEntreprise::count());
    }

    public function test_le_champ_piege_bloque_les_robots(): void
    {
        $this->post('/entreprises', $this->donnees(['site_web' => 'http://spam.example']));

        $this->assertSame(0, DemandeEntreprise::count());
    }

    public function test_le_formulaire_est_limite_en_frequence(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/entreprises', $this->donnees());
        }

        $this->post('/entreprises', $this->donnees())->assertStatus(429);
    }

    public function test_controle_d_acces_de_l_administration(): void
    {
        $demande = $this->demande();

        $this->get('/admin/entreprises')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/admin/entreprises')->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->get("/admin/entreprises/{$demande->id}")->assertForbidden();
        $this->actingAs($this->utilisateur('candidat'))->put("/admin/entreprises/{$demande->id}", ['statut' => 'traitee'])->assertForbidden();

        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/entreprises')->assertOk()->assertSee('Entreprise A');
        $this->actingAs($this->utilisateur('admin'))->get("/admin/entreprises/{$demande->id}")->assertOk()->assertSee('Objectifs de test');
    }

    public function test_l_administration_traite_la_demande_et_journalise(): void
    {
        $demande = $this->demande();
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->put("/admin/entreprises/{$demande->id}", ['statut' => 'en_cours', 'notes_internes' => 'Rappeler mardi'])
            ->assertSessionHasNoErrors();

        $demande->refresh();
        $this->assertSame('en_cours', $demande->statut);
        $this->assertSame('Rappeler mardi', $demande->notes_internes);
        $this->assertDatabaseHas('logs_activites', ['user_id' => $gestionnaire->id, 'objet_type' => 'DemandeEntreprise', 'objet_id' => $demande->id]);

        $this->actingAs($gestionnaire)->put("/admin/entreprises/{$demande->id}", ['statut' => 'inconnu'])->assertSessionHasErrors('statut');
    }

    public function test_filtre_et_recherche(): void
    {
        $this->demande(['entreprise' => 'Alpha Transport', 'statut' => 'nouvelle']);
        $this->demande(['entreprise' => 'Beta Banque', 'statut' => 'traitee']);
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->get('/admin/entreprises?statut=traitee')->assertSee('Beta Banque')->assertDontSee('Alpha Transport');
        $this->actingAs($gestionnaire)->get('/admin/entreprises?q=Alpha')->assertSee('Alpha Transport')->assertDontSee('Beta Banque');
    }

    public function test_le_contenu_saisi_est_echappe_dans_l_administration(): void
    {
        $demande = $this->demande(['objectifs' => '<script>alert(1)</script>', 'entreprise' => '<b>Piege</b>']);

        $this->actingAs($this->utilisateur('gestionnaire'))->get("/admin/entreprises/{$demande->id}")
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>Piege</b>', false);
    }

    public function test_les_liens_apparaissent_sur_l_accueil_et_le_tableau_de_bord(): void
    {
        $this->demande();

        $this->get('/')->assertOk()->assertSee('Demander une formation sur mesure');
        $this->actingAs($this->utilisateur('gestionnaire'))->get('/dashboard')->assertOk()->assertSee('Demandes des entreprises');
    }
}
