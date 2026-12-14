<?php

namespace Tests\Feature;

use App\Mail\CandidatureStatutMail;
use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Document;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\Salle;
use App\Models\Seance;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SessionsDureesTest extends TestCase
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

    private function formation(?int $duree = 20, array $extra = []): Formation
    {
        return Formation::create(array_merge([
            'categorie_id' => $this->categorie->id, 'titre' => 'Formation test', 'slug' => 'formation-test-'.uniqid(),
            'statut' => 'publiee', 'description' => 'Texte', 'duree_heures' => $duree,
        ], $extra));
    }

    /** Session du lundi 1er au vendredi 5 mars 2027. */
    private function creerSession(Formation $f, array $extra = []): SessionFormation
    {
        return SessionFormation::create(array_merge([
            'formation_id' => $f->id, 'capacite_max' => 10, 'statut' => 'ouverte',
            'date_debut' => '2027-03-01 09:00', 'date_fin' => '2027-03-05 17:00',
        ], $extra));
    }

    private function sessionFuture(Formation $f, array $extra = []): SessionFormation
    {
        return $this->creerSession($f, array_merge(['date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(14)], $extra));
    }

    private function donneesFormation(array $extra = []): array
    {
        return array_merge(['categorie_id' => $this->categorie->id, 'titre' => 'Nouvelle formation', 'public_cible' => 'tous', 'duree_heures' => 20], $extra);
    }

    private function donneesSession(Formation $f, array $extra = []): array
    {
        return array_merge([
            'formation_id' => $f->id, 'date_debut' => '2027-03-01 09:00', 'date_fin' => '2027-03-05 17:00',
            'capacite_max' => 10, 'statut' => 'planifiee',
        ], $extra);
    }

    // ---------------- A. Durée obligatoire ----------------

    public function test_creation_sans_duree_refusee_avec_un_message_explicite(): void
    {
        $donnees = $this->donneesFormation();
        unset($donnees['duree_heures']);

        $this->actingAs($this->utilisateur('gestionnaire'))->post('/admin/formations', $donnees)
            ->assertSessionHasErrors(['duree_heures' => "La durée de la formation est obligatoire : indiquez le nombre total d'heures (par exemple 20)."]);
        $this->assertSame(0, Formation::count());
    }

    public function test_duree_zero_negative_ou_non_numerique_refusees(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        foreach (['0', '-5', 'abc', '7.5', ''] as $valeur) {
            $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['duree_heures' => $valeur]))
                ->assertSessionHasErrors('duree_heures');
        }
        $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['duree_heures' => 0]))
            ->assertSessionHasErrors(['duree_heures' => 'La durée doit être strictement supérieure à zéro.']);
        $this->assertSame(0, Formation::count());
    }

    public function test_creation_avec_une_duree_valide_acceptee(): void
    {
        $gestionnaire = $this->utilisateur('gestionnaire');

        foreach ([10, 15, 20, 35] as $heures) {
            $this->actingAs($gestionnaire)->post('/admin/formations', $this->donneesFormation(['titre' => "Formation de $heures heures", 'duree_heures' => $heures]))
                ->assertSessionHasNoErrors();
            $this->assertDatabaseHas('formations', ['titre' => "Formation de $heures heures", 'duree_heures' => $heures]);
        }
    }

    public function test_modification_sans_duree_refusee_et_donnee_inchangee(): void
    {
        $f = $this->formation(20);
        $donnees = $this->donneesFormation(['titre' => 'Titre modifie']);
        unset($donnees['duree_heures']);

        $this->actingAs($this->utilisateur('gestionnaire'))->put("/admin/formations/{$f->id}", $donnees)->assertSessionHasErrors('duree_heures');

        $this->assertSame(20, $f->fresh()->duree_heures);
        $this->assertSame('Formation test', $f->fresh()->titre);
    }

    public function test_le_formulaire_affiche_l_unite_de_duree(): void
    {
        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/formations/create')
            ->assertOk()->assertSee('Durée totale de la formation (en heures)')->assertSee('heures');
    }

    public function test_une_formation_sans_duree_ne_peut_pas_etre_publiee(): void
    {
        $ancienne = $this->formation(null, ['statut' => 'brouillon']);

        $this->actingAs($this->utilisateur('gestionnaire'))->patch("/admin/formations/{$ancienne->id}/statut", ['statut' => 'publiee'])
            ->assertSessionHasErrors('statut');
        $this->assertSame('brouillon', $ancienne->fresh()->statut);
    }

    public function test_la_commande_signale_les_formations_sans_duree(): void
    {
        $this->artisan('formations:durees-manquantes')->assertExitCode(0);

        $this->formation(null, ['titre' => 'Sans duree']);
        $this->artisan('formations:durees-manquantes')->assertExitCode(1);
    }

    // ---------------- B. Sessions ----------------

    public function test_session_sans_date_de_debut_ou_de_fin_refusee(): void
    {
        $f = $this->formation();
        $gestionnaire = $this->utilisateur('gestionnaire');

        foreach (['date_debut', 'date_fin'] as $champ) {
            $donnees = $this->donneesSession($f);
            unset($donnees[$champ]);
            $this->actingAs($gestionnaire)->post('/admin/sessions', $donnees)->assertSessionHasErrors($champ);
        }
        $this->assertSame(0, SessionFormation::count());
    }

    public function test_coherence_des_dates_et_formation_obligatoire(): void
    {
        $f = $this->formation();
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post('/admin/sessions', $this->donneesSession($f, ['date_fin' => '2027-02-28 10:00']))->assertSessionHasErrors('date_fin');
        $donnees = $this->donneesSession($f);
        unset($donnees['formation_id']);
        $this->actingAs($gestionnaire)->post('/admin/sessions', $donnees)->assertSessionHasErrors('formation_id');
    }

    public function test_creation_avec_reference_modalite_et_lieu_puis_valeurs_par_defaut(): void
    {
        $f = $this->formation();
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post('/admin/sessions', $this->donneesSession($f, ['reference' => 'DEC-2027-A', 'modalite' => 'hybride', 'lieu' => 'Salle B + visioconference']))
            ->assertSessionHasNoErrors();
        $a = SessionFormation::first();
        $this->assertSame('DEC-2027-A', $a->reference);
        $this->assertSame('hybride', $a->modalite);

        $this->actingAs($gestionnaire)->post('/admin/sessions', $this->donneesSession($f, ['date_debut' => '2027-04-01 09:00', 'date_fin' => '2027-04-02 17:00']));
        $b = SessionFormation::where('id', '!=', $a->id)->first();
        $this->assertMatchesRegularExpression('/^SES-\d{4}-\d{4}$/', $b->reference);
        $this->assertSame('presentiel', $b->modalite);

        $this->actingAs($gestionnaire)->post('/admin/sessions', $this->donneesSession($f, ['modalite' => 'sur-la-lune']))->assertSessionHasErrors('modalite');
    }

    public function test_le_statut_programmee_est_affiche(): void
    {
        $this->creerSession($this->formation(), ['statut' => 'planifiee']);

        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/sessions')->assertOk()->assertSee('Programmée');
    }

    // ---------------- C. Durée, séances et période ----------------

    public function test_ajout_d_une_seance_valide_calcule_sa_duree(): void
    {
        $s = $this->creerSession($this->formation(20));

        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '09:00', 'heure_fin' => '13:00', 'theme' => 'Introduction'])
            ->assertSessionHasNoErrors();

        $seance = Seance::first();
        $this->assertSame(240, $seance->duree_minutes);
        $this->assertSame('Introduction', $seance->theme);
        $this->assertSame(240, $s->minutesProgrammees());
    }

    public function test_seance_hors_periode_ou_horaires_incoherents_refuses(): void
    {
        $s = $this->creerSession($this->formation(20));
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-10', 'heure_debut' => '09:00', 'heure_fin' => '13:00'])->assertSessionHasErrors('date');
        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '13:00', 'heure_fin' => '09:00'])->assertSessionHasErrors('heure_fin');
        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '09:00', 'heure_fin' => '09:00'])->assertSessionHasErrors('heure_fin');
        $this->assertSame(0, Seance::count());
    }

    public function test_deux_seances_ne_peuvent_pas_se_chevaucher_mais_peuvent_s_enchainer(): void
    {
        $s = $this->creerSession($this->formation(20));
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '09:00', 'heure_fin' => '12:00'])->assertSessionHasNoErrors();
        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '11:00', 'heure_fin' => '13:00'])->assertSessionHasErrors('date');
        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '12:00', 'heure_fin' => '14:00'])->assertSessionHasNoErrors();

        $this->assertSame(2, Seance::count());
    }

    public function test_les_seances_ne_peuvent_pas_depasser_la_duree_de_la_formation(): void
    {
        $s = $this->creerSession($this->formation(6));
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-01', 'heure_debut' => '09:00', 'heure_fin' => '13:00'])->assertSessionHasNoErrors();
        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '09:00', 'heure_fin' => '13:00'])
            ->assertSessionHasErrors(['date' => 'Cette séance dépasserait la durée de la formation (6 h) : il reste 2 h à programmer.']);
        $this->actingAs($gestionnaire)->post("/admin/sessions/{$s->id}/seances", ['date' => '2027-03-02', 'heure_debut' => '09:00', 'heure_fin' => '11:00'])->assertSessionHasNoErrors();

        $this->assertSame(360, $s->minutesProgrammees());
    }

    public function test_la_repartition_automatique_s_arrete_a_la_duree_de_la_formation(): void
    {
        $s = $this->creerSession($this->formation(8)); // 2 séances de 4 h suffisent

        $this->actingAs($this->utilisateur('gestionnaire'))
            ->post("/admin/sessions/{$s->id}/seances/generer", ['jours' => [1, 3, 5], 'heure_debut' => '09:00', 'heure_fin' => '13:00'])
            ->assertSessionHasNoErrors();

        $dates = Seance::orderBy('date')->pluck('date')->all();
        $this->assertSame(['2027-03-01', '2027-03-03'], $dates); // lundi et mercredi, pas le vendredi
        $this->assertSame(480, $s->minutesProgrammees());

        // Rien à ajouter : la durée est atteinte
        $this->actingAs($this->utilisateur('gestionnaire'))
            ->post("/admin/sessions/{$s->id}/seances/generer", ['jours' => [5], 'heure_debut' => '09:00', 'heure_fin' => '13:00'])
            ->assertSessionHasErrors('jours');
    }

    public function test_la_page_des_seances_distingue_les_trois_durees(): void
    {
        $s = $this->creerSession($this->formation(20));
        Seance::create(['session_id' => $s->id, 'date' => '2027-03-01', 'heure_debut' => '09:00:00', 'heure_fin' => '13:00:00', 'duree_minutes' => 240]);

        $this->actingAs($this->utilisateur('gestionnaire'))->get("/admin/sessions/{$s->id}/seances")
            ->assertOk()->assertSee('Durée totale de la formation')->assertSee('20 h')->assertSee('Heures programmées')
            ->assertSee('4 h')->assertSee('Il reste 16 h à programmer')->assertSee('Du 01/03/2027 au 05/03/2027');
    }

    public function test_suppression_d_une_seance_et_controle_d_acces(): void
    {
        $s = $this->creerSession($this->formation(20));
        $seance = Seance::create(['session_id' => $s->id, 'date' => '2027-03-01', 'heure_debut' => '09:00:00', 'heure_fin' => '13:00:00', 'duree_minutes' => 240]);

        $this->get("/admin/sessions/{$s->id}/seances")->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get("/admin/sessions/{$s->id}/seances")->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->delete("/admin/sessions/{$s->id}/seances/{$seance->id}")->assertForbidden();

        $this->actingAs($this->utilisateur('gestionnaire'))->delete("/admin/sessions/{$s->id}/seances/{$seance->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Seance::count());
    }

    public function test_on_ne_peut_pas_deplacer_la_periode_en_laissant_des_seances_dehors(): void
    {
        $f = $this->formation(20);
        $s = $this->creerSession($f);
        Seance::create(['session_id' => $s->id, 'date' => '2027-03-05', 'heure_debut' => '09:00:00', 'heure_fin' => '13:00:00', 'duree_minutes' => 240]);

        $this->actingAs($this->utilisateur('gestionnaire'))->put("/admin/sessions/{$s->id}", $this->donneesSession($f, ['date_fin' => '2027-03-03 17:00']))
            ->assertSessionHasErrors('date_debut');
    }

    // ---------------- E. Affichage public ----------------

    public function test_la_fiche_affiche_duree_periode_modalite_places_et_statut_des_inscriptions(): void
    {
        $f = $this->formation(20, ['slug' => 'fiche-publique']);
        $this->sessionFuture($f, ['reference' => 'OUV-1', 'modalite' => 'hybride', 'capacite_max' => 8, 'salle_id' => Salle::create(['nom' => 'Salle Alpha', 'capacite' => 30])->id]);
        $this->sessionFuture($f, ['reference' => 'PLE-1', 'statut' => 'complete', 'capacite_max' => 5, 'salle_id' => Salle::create(['nom' => 'Salle Beta', 'capacite' => 30])->id]);
        $this->sessionFuture($f, ['reference' => 'PRO-1', 'statut' => 'planifiee', 'salle_id' => Salle::create(['nom' => 'Salle Gamma', 'capacite' => 30])->id]);

        $reponse = $this->get('/formations/fiche-publique')->assertOk();
        $reponse->assertSee('Durée totale de la formation')->assertSee('20 heures');
        $reponse->assertSee('OUV-1')->assertSee('Hybride')->assertSee('8 place(s) restante(s) sur 8')->assertSee('Inscriptions ouvertes')->assertSee('Salle Alpha');
        $reponse->assertSee('PLE-1')->assertSee('Complète');
        $reponse->assertDontSee('PRO-1')->assertDontSee('Salle Gamma'); // programmée : non visible du public
    }

    public function test_la_fiche_affiche_les_seances_de_chaque_session(): void
    {
        $f = $this->formation(8, ['slug' => 'fiche-seances']);
        $s = $this->sessionFuture($f);
        Seance::create(['session_id' => $s->id, 'date' => $s->date_debut->toDateString(), 'heure_debut' => '09:00:00', 'heure_fin' => '13:00:00', 'duree_minutes' => 240, 'theme' => 'Premiers pas']);
        Seance::create(['session_id' => $s->id, 'date' => $s->date_debut->copy()->addDay()->toDateString(), 'heure_debut' => '09:00:00', 'heure_fin' => '13:00:00', 'duree_minutes' => 240]);

        $this->get('/formations/fiche-seances')->assertOk()->assertSee('2 séance(s) · 8 h au total')->assertSee('09:00 - 13:00')->assertSee('Premiers pas');
    }

    // ---------------- D. Inscription aux sessions ----------------

    private function candidatComplet(Formation $f, array $extra = [], ?string $email = null): array
    {
        $candidat = $this->utilisateur('candidat', ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => $email ?? 'candidat'.uniqid().'@example.com']);
        $c = Candidature::create(array_merge(['user_id' => $candidat->id, 'formation_id' => $f->id, 'statut' => 'brouillon', 'motivation' => 'Je souhaite suivre cette formation.'], $extra));
        foreach (['piece_identite', 'diplome'] as $type) {
            Document::create(['candidature_id' => $c->id, 'type' => $type, 'nom_original' => "$type.pdf", 'chemin_prive' => "x/$type", 'mime' => 'application/pdf', 'taille_octets' => 10, 'hash_sha256' => str_repeat('a', 64)]);
        }

        return [$candidat, $c];
    }

    public function test_le_candidat_voit_et_choisit_une_session_ouverte_avec_des_places(): void
    {
        $f = $this->formation();
        $ouverte = $this->sessionFuture($f, ['reference' => 'OUV-1']);
        $complete = $this->sessionFuture($f, ['reference' => 'PLE-1', 'statut' => 'complete']);
        $programmee = $this->sessionFuture($f, ['reference' => 'PRO-1', 'statut' => 'planifiee']);
        [$candidat, $c] = $this->candidatComplet($f);

        $page = $this->actingAs($candidat)->get("/candidatures/{$c->id}")->assertOk()->assertSee('Session souhaitée');
        $this->assertStringContainsString('<option value="'.$ouverte->id.'"', $page->getContent());
        $this->assertStringNotContainsString('<option value="'.$complete->id.'"', $page->getContent());
        $this->assertStringNotContainsString('<option value="'.$programmee->id.'"', $page->getContent());

        $this->actingAs($candidat)->put("/candidatures/{$c->id}", ['motivation' => 'Texte', 'session_souhaitee_id' => $ouverte->id])->assertSessionHasNoErrors();
        $this->assertSame($ouverte->id, $c->fresh()->session_souhaitee_id);

        $this->actingAs($candidat)->put("/candidatures/{$c->id}", ['motivation' => 'Texte', 'session_souhaitee_id' => $complete->id])->assertSessionHasErrors('session_souhaitee_id');
        $this->assertSame($ouverte->id, $c->fresh()->session_souhaitee_id); // inchangé
    }

    public function test_la_session_est_exigee_a_la_soumission_seulement_si_des_sessions_sont_disponibles(): void
    {
        $f = $this->formation();
        [$candidat, $c] = $this->candidatComplet($f);

        // Aucune session disponible : on peut soumettre sans choisir
        $this->actingAs($candidat)->post("/candidatures/{$c->id}/soumettre")->assertSessionHasNoErrors();
        $this->assertSame('soumise', $c->fresh()->statut);

        // Une session est disponible : le choix devient obligatoire
        $g = $this->formation(20, ['titre' => 'Autre formation']);
        [$candidat2, $c2] = $this->candidatComplet($g);
        $session = $this->sessionFuture($g);
        $this->actingAs($candidat2)->post("/candidatures/{$c2->id}/soumettre")->assertSessionHasErrors('session_souhaitee_id');
        $this->assertSame('brouillon', $c2->fresh()->statut);

        $c2->update(['session_souhaitee_id' => $session->id]);
        $this->actingAs($candidat2)->post("/candidatures/{$c2->id}/soumettre")->assertSessionHasNoErrors();
        $this->assertSame('soumise', $c2->fresh()->statut);
    }

    public function test_soumission_refusee_si_la_session_choisie_est_devenue_complete(): void
    {
        $f = $this->formation();
        $session = $this->sessionFuture($f, ['capacite_max' => 1]);
        $autre = $this->sessionFuture($f, ['reference' => 'AUTRE']);
        [$candidat, $c] = $this->candidatComplet($f, ['session_souhaitee_id' => $session->id]);

        Inscription::create(['user_id' => $this->utilisateur('apprenant')->id, 'session_id' => $session->id, 'statut' => 'confirmee', 'inscrit_le' => now()]);
        $session->update(['statut' => 'complete']);

        $this->actingAs($candidat)->post("/candidatures/{$c->id}/soumettre")->assertSessionHasErrors('session_souhaitee_id');
        $this->assertSame('brouillon', $c->fresh()->statut);
    }

    public function test_inscription_a_une_session_complete_refusee_et_a_une_session_ouverte_autorisee(): void
    {
        $f = $this->formation();
        $ouverte = $this->sessionFuture($f);
        $complete = $this->sessionFuture($f, ['statut' => 'complete', 'capacite_max' => 1]);
        Inscription::create(['user_id' => $this->utilisateur('apprenant')->id, 'session_id' => $complete->id, 'statut' => 'confirmee', 'inscrit_le' => now()]);
        $gestionnaire = $this->utilisateur('gestionnaire');
        [, $c] = $this->candidatComplet($f, ['statut' => 'acceptee', 'numero_dossier' => 'CCTP-2026-90001', 'soumise_le' => now()]);

        $this->actingAs($gestionnaire)->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $complete->id])->assertSessionHasErrors('session_id');
        $this->assertSame('acceptee', $c->fresh()->statut);

        $this->actingAs($gestionnaire)->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $ouverte->id])->assertSessionHasNoErrors();
        $this->assertSame('inscription_confirmee', $c->fresh()->statut);
    }

    public function test_seul_un_administrateur_peut_inscrire_hors_capacite(): void
    {
        $f = $this->formation();
        $complete = $this->sessionFuture($f, ['statut' => 'complete', 'capacite_max' => 1]);
        Inscription::create(['user_id' => $this->utilisateur('apprenant')->id, 'session_id' => $complete->id, 'statut' => 'confirmee', 'inscrit_le' => now()]);
        [, $c] = $this->candidatComplet($f, ['statut' => 'acceptee', 'numero_dossier' => 'CCTP-2026-90002', 'soumise_le' => now()]);

        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $complete->id, 'forcer' => '1'])->assertSessionHasErrors('session_id');
        $this->assertSame('acceptee', $c->fresh()->statut);

        $admin = $this->utilisateur('admin');
        $this->actingAs($admin)->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $complete->id, 'forcer' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('inscription_confirmee', $c->fresh()->statut);
        $this->assertSame(2, Inscription::where('session_id', $complete->id)->where('statut', 'confirmee')->count());
        $this->assertDatabaseHas('logs_activites', ['user_id' => $admin->id, 'action' => 'inscription.hors_capacite']);
    }

    public function test_les_emails_mentionnent_la_session_concernee(): void
    {
        Mail::fake();
        $f = $this->formation();
        $session = $this->creerSession($f); // du 01/03/2027 au 05/03/2027
        [$candidat, $c] = $this->candidatComplet($f, ['statut' => 'en_examen', 'session_souhaitee_id' => $session->id, 'numero_dossier' => 'CCTP-2026-90003', 'soumise_le' => now()], 'awa@example.com');
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->patch("/admin/candidatures/{$c->id}/statut", ['statut' => 'acceptee'])->assertSessionHasNoErrors();
        Mail::assertSent(CandidatureStatutMail::class, fn ($m) => $m->hasTo('awa@example.com')
            && str_contains($m->render(), 'Session souhaitée') && str_contains($m->render(), 'Du 01/03/2027 au 05/03/2027'));

        $this->actingAs($gestionnaire)->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $session->id])->assertSessionHasNoErrors();
        Mail::assertSent(CandidatureStatutMail::class, fn ($m) => $m->hasSubject('Votre inscription est confirmée')
            && str_contains($m->render(), 'Du 01/03/2027 au 05/03/2027') && ! str_contains($m->render(), 'Session souhaitée'));
    }

    public function test_la_page_admin_du_dossier_montre_la_session_souhaitee_et_la_preselectionne(): void
    {
        $f = $this->formation();
        $session = $this->sessionFuture($f);
        [, $c] = $this->candidatComplet($f, ['statut' => 'acceptee', 'session_souhaitee_id' => $session->id, 'numero_dossier' => 'CCTP-2026-90004', 'soumise_le' => now()]);

        $page = $this->actingAs($this->utilisateur('gestionnaire'))->get("/admin/candidatures/{$c->id}")->assertOk()->assertSee('Session souhaitée');
        $this->assertMatchesRegularExpression('/<option value="'.$session->id.'" selected/', $page->getContent());
        $this->assertStringNotContainsString('name="forcer"', $page->getContent()); // réservé aux administrateurs

        $this->actingAs($this->utilisateur('admin'))->get("/admin/candidatures/{$c->id}")->assertSee('name="forcer"', false);
    }
}
