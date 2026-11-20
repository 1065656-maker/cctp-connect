<?php

namespace Tests\Feature;

use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatistiqueTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $categorie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
    }

    private function utilisateur(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(['statut' => 'actif'] + $attrs);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function formation(string $slug, string $statut = 'publiee'): Formation
    {
        return Formation::create(['categorie_id' => $this->categorie->id, 'titre' => 'F '.$slug, 'slug' => $slug, 'statut' => $statut, 'description' => 'T']);
    }

    private function candidature(Formation $f, string $statut, array $profil = []): Candidature
    {
        return Candidature::create([
            'user_id' => $this->utilisateur('candidat', $profil)->id, 'formation_id' => $f->id, 'statut' => $statut,
            'soumise_le' => $statut === 'brouillon' ? null : now(),
        ]);
    }

    public function test_controle_d_acces(): void
    {
        $this->get('/admin/statistiques')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/admin/statistiques')->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->get('/admin/statistiques')->assertForbidden();
        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/statistiques')->assertOk();
    }

    public function test_les_indicateurs_sont_calcules_sur_les_donnees_reelles(): void
    {
        $f1 = $this->formation('un');
        $f2 = $this->formation('deux');
        $this->formation('brouillon', 'brouillon');

        $this->candidature($f1, 'soumise');
        $this->candidature($f1, 'en_examen');
        $this->candidature($f1, 'acceptee');
        $this->candidature($f2, 'inscription_confirmee');
        $this->candidature($f2, 'refusee');
        $this->candidature($f2, 'brouillon'); // exclu : jamais soumis

        $stats = $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/statistiques')->viewData('stats');

        $this->assertSame(2, $stats['formations_publiees']);
        $this->assertSame(5, $stats['candidatures_total']);
        $this->assertSame(2, $stats['candidatures_en_attente']);
        $this->assertSame(66.7, $stats['taux_acceptation']); // 2 acceptées sur 3 décidées
        $this->assertSame(3, (int) $stats['plus_demandees']->firstWhere('titre', 'F un')->nb);
    }

    public function test_sans_donnees_le_taux_n_est_pas_invente(): void
    {
        $stats = $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/statistiques')->viewData('stats');

        $this->assertNull($stats['taux_acceptation']);
        $this->assertSame(0, $stats['candidatures_total']);
        $this->assertSame(0, $stats['apprenants']);
        $this->assertCount(12, $stats['par_mois']);
    }

    public function test_apprenants_sessions_et_inscriptions_par_formation(): void
    {
        $f = $this->formation('un');
        $session = SessionFormation::create([
            'formation_id' => $f->id, 'capacite_max' => 10, 'statut' => 'ouverte',
            'date_debut' => now()->addDays(5), 'date_fin' => now()->addDays(5)->addHours(3),
        ]);
        foreach (['confirmee', 'confirmee', 'annulee'] as $statut) {
            Inscription::create(['user_id' => $this->utilisateur('apprenant')->id, 'session_id' => $session->id, 'statut' => $statut, 'inscrit_le' => now()]);
        }

        $stats = $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/statistiques')->viewData('stats');

        $this->assertSame(2, $stats['apprenants']);
        $this->assertSame(1, $stats['sessions_programmees']);
        $this->assertSame(2, (int) $stats['par_formation']->first()->nb);
    }

    public function test_repartition_etudiants_professionnels(): void
    {
        $f = $this->formation('un');
        $this->candidature($f, 'soumise', ['type_public' => 'etudiant']);
        $this->candidature($f, 'soumise', ['type_public' => 'etudiant']);
        $this->candidature($f, 'soumise', ['type_public' => 'professionnel']);
        $this->candidature($f, 'soumise');

        $repartition = $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/statistiques')->viewData('stats')['repartition_public'];

        $this->assertSame(2, $repartition['etudiant']);
        $this->assertSame(1, $repartition['professionnel']);
        $this->assertSame(1, $repartition['non_renseigne']);
    }

    public function test_le_candidat_renseigne_son_profil_dans_son_dossier(): void
    {
        $candidat = $this->utilisateur('candidat');
        $c = Candidature::create(['user_id' => $candidat->id, 'formation_id' => $this->formation('un')->id, 'statut' => 'brouillon']);

        $this->actingAs($candidat)->put("/candidatures/{$c->id}", ['motivation' => 'Texte', 'type_public' => 'professionnel'])
            ->assertSessionHasNoErrors();
        $this->assertSame('professionnel', $candidat->fresh()->type_public);

        $this->actingAs($candidat)->put("/candidatures/{$c->id}", ['motivation' => 'Texte', 'type_public' => 'pirate'])
            ->assertSessionHasErrors('type_public');
    }
}
