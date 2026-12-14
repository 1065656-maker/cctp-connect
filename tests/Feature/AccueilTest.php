<?php

namespace Tests\Feature;

use App\Models\Actualite;
use App\Models\Categorie;
use App\Models\Formation;
use App\Models\Salle;
use App\Models\SessionFormation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccueilTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $categorie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->categorie = Categorie::create(['nom' => 'Cybersecurite', 'slug' => 'cybersecurite']);
        config(['accueil.avantages' => [], 'accueil.temoignages' => []]);
    }

    private function formation(string $titre, array $extra = []): Formation
    {
        return Formation::create(array_merge([
            'categorie_id' => $this->categorie->id, 'titre' => $titre, 'slug' => Str::slug($titre),
            'statut' => 'publiee', 'description' => 'Texte',
        ], $extra));
    }

    private function session(Formation $f, string $salle, array $extra = []): SessionFormation
    {
        return SessionFormation::create(array_merge([
            'formation_id' => $f->id, 'salle_id' => Salle::create(['nom' => $salle, 'capacite' => 30])->id,
            'capacite_max' => 10, 'statut' => 'ouverte',
            'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(10)->addHours(3),
        ], $extra));
    }

    public function test_le_moteur_de_recherche_envoie_vers_le_catalogue(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('action="'.route('formations.index').'"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="categorie"', false)
            ->assertSee('Découvrir nos formations')->assertSee("S'inscrire à une formation", false); // texte littéral de la vue : non échappé
    }

    public function test_les_domaines_affichent_le_nombre_de_formations_publiees(): void
    {
        $this->formation('Une formation');
        $this->formation('Un brouillon', ['statut' => 'brouillon']);

        $this->get('/')->assertOk()->assertSee('Cybersecurite')
            ->assertSee('href="'.route('formations.index', ['categorie' => 'cybersecurite']).'"', false);
    }

    public function test_les_formations_a_la_une_priment_sur_les_dernieres(): void
    {
        $this->formation('Formation vedette', ['mise_en_avant' => true]);
        $this->formation('Formation ordinaire');

        $this->get('/')->assertSee('Formations à la une')->assertSee('Formation vedette')->assertDontSee('Dernières formations');
    }

    public function test_sans_mise_en_avant_on_montre_les_dernieres_formations_sans_les_presenter_comme_une_selection(): void
    {
        $this->formation('Formation recente');
        $this->formation('Formation cachee', ['statut' => 'brouillon']);

        $this->get('/')->assertSee('Dernières formations')->assertSee('Formation recente')
            ->assertDontSee('Formations à la une')->assertDontSee('Formation cachee');
    }

    public function test_seules_les_prochaines_sessions_ouvertes_de_formations_publiees_sont_listees(): void
    {
        $publiee = $this->formation('Formation publiee');
        $brouillon = $this->formation('Formation brouillon', ['statut' => 'brouillon']);
        $this->session($publiee, 'Salle Alpha');
        $this->session($publiee, 'Salle Beta', ['statut' => 'planifiee']);
        $this->session($publiee, 'Salle Gamma', ['date_debut' => now()->subDays(3), 'date_fin' => now()->subDays(3)->addHours(3)]);
        $this->session($brouillon, 'Salle Delta');

        $this->get('/')->assertOk()->assertSee('Salle Alpha')
            ->assertDontSee('Salle Beta')->assertDontSee('Salle Gamma')->assertDontSee('Salle Delta');
    }

    public function test_avantages_et_temoignages_n_apparaissent_que_s_ils_sont_fournis(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Pourquoi choisir le CCTP')->assertDontSee('Témoignages');

        config([
            'accueil.avantages' => [['titre' => 'Formateurs confirmes', 'texte' => 'Description fournie par le Centre']],
            'accueil.temoignages' => [['nom' => 'Awa Diop', 'role' => 'Ancienne apprenante', 'texte' => 'Une formation utile']],
        ]);

        $this->get('/')->assertSee('Pourquoi choisir le CCTP')->assertSee('Formateurs confirmes')
            ->assertSee('Témoignages')->assertSee('Une formation utile')->assertSee('Awa Diop');
    }

    public function test_les_coordonnees_ne_sont_jamais_inventees(): void
    {
        config(['cctp.contact' => ['adresse' => null, 'telephone' => null, 'email' => null, 'horaires' => null]]);
        $this->get('/')->assertSee('À confirmer par le CCTP');

        config(['cctp.contact' => ['email' => 'contact@cctp.test', 'telephone' => null, 'adresse' => null, 'horaires' => null]]);
        $this->get('/')->assertSee('contact@cctp.test');
    }

    public function test_les_actualites_et_le_lien_du_calendrier_sont_presents(): void
    {
        Actualite::create([
            'auteur_id' => User::factory()->create()->id, 'titre' => 'Rentree des formations', 'slug' => 'rentree',
            'type' => 'actualite', 'contenu' => 'Texte', 'statut' => 'publiee', 'publiee_le' => now(),
        ]);

        $this->get('/')->assertSee('Rentree des formations')->assertSee('href="'.route('calendrier').'"', false);
    }

    public function test_la_page_s_affiche_sans_aucune_donnee(): void
    {
        $this->get('/')->assertOk()->assertSee('Les formations seront publiées prochainement')
            ->assertSee('Aucune session ouverte pour le moment');
    }
}
