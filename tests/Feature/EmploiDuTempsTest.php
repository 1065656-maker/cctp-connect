<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Formateur;
use App\Models\Formation;
use App\Models\Inscription;
use App\Models\Role;
use App\Models\Salle;
use App\Models\Seance;
use App\Models\SessionFormation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmploiDuTempsTest extends TestCase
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
        $user = User::factory()->create(array_merge(['statut' => 'actif'], $attrs));
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function formation(string $titre = 'Reseaux avances'): Formation
    {
        return Formation::create(['categorie_id' => $this->categorie->id, 'titre' => $titre, 'slug' => 'f-'.uniqid(), 'statut' => 'publiee', 'description' => 'T', 'duree_heures' => 20]);
    }

    private function creerSession(Formation $f, array $extra = []): SessionFormation
    {
        return SessionFormation::create(array_merge([
            'formation_id' => $f->id, 'capacite_max' => 10, 'statut' => 'ouverte',
            'date_debut' => now()->addDays(2), 'date_fin' => now()->addDays(10),
        ], $extra));
    }

    private function seance(SessionFormation $s, int $jours, ?string $theme = null, string $debut = '09:00:00', string $fin = '13:00:00'): Seance
    {
        return Seance::create([
            'session_id' => $s->id, 'date' => now()->addDays($jours)->toDateString(), 'heure_debut' => $debut, 'heure_fin' => $fin,
            'duree_minutes' => Seance::minutesEntre(substr($debut, 0, 5), substr($fin, 0, 5)), 'theme' => $theme,
        ]);
    }

    private function inscrire(User $user, SessionFormation $s, string $statut = 'confirmee'): void
    {
        Inscription::create(['user_id' => $user->id, 'session_id' => $s->id, 'statut' => $statut, 'inscrit_le' => now()]);
    }

    private function formateur(array $attrs = []): array
    {
        $user = $this->utilisateur('formateur', $attrs);

        return [$user, Formateur::create(['user_id' => $user->id])];
    }

    // ---------------- Apprenant ----------------

    public function test_les_pages_exigent_une_connexion(): void
    {
        $this->get('/mon-emploi-du-temps')->assertRedirect('/login');
        $this->get('/mon-emploi-du-temps/agenda.ics')->assertRedirect('/login');
        $this->get('/formateur/emploi-du-temps')->assertRedirect('/login');
    }

    public function test_l_apprenant_ne_voit_que_les_seances_de_ses_sessions(): void
    {
        $moi = $this->utilisateur('apprenant');
        $autre = $this->utilisateur('apprenant');
        $f = $this->formation();
        $a = $this->creerSession($f);
        $b = $this->creerSession($f);
        $this->seance($a, 3, 'Theme pour moi');
        $this->seance($b, 3, 'Theme pour un autre');
        $this->inscrire($moi, $a);
        $this->inscrire($autre, $b);

        $this->actingAs($moi)->get('/mon-emploi-du-temps')->assertOk()->assertSee('Theme pour moi')->assertDontSee('Theme pour un autre');
    }

    public function test_inscription_annulee_ou_session_annulee_non_affichees(): void
    {
        $moi = $this->utilisateur('apprenant');
        $f = $this->formation();
        $annulee = $this->creerSession($f);
        $sessionAnnulee = $this->creerSession($f, ['statut' => 'annulee']);
        $this->seance($annulee, 3, 'Inscription annulee');
        $this->seance($sessionAnnulee, 3, 'Session annulee');
        $this->inscrire($moi, $annulee, 'annulee');
        $this->inscrire($moi, $sessionAnnulee);

        $this->actingAs($moi)->get('/mon-emploi-du-temps')->assertOk()->assertDontSee('Inscription annulee')->assertDontSee('Session annulee');
    }

    public function test_les_seances_passees_sont_masquees_par_defaut(): void
    {
        $moi = $this->utilisateur('apprenant');
        $s = $this->creerSession($this->formation(), ['date_debut' => now()->subDays(10), 'date_fin' => now()->addDays(10)]);
        $this->seance($s, -5, 'Seance passee');
        $this->seance($s, 5, 'Seance a venir');
        $this->inscrire($moi, $s);

        $this->actingAs($moi)->get('/mon-emploi-du-temps')->assertSee('Seance a venir')->assertDontSee('Seance passee');
        $this->actingAs($moi)->get('/mon-emploi-du-temps?passees=1')->assertSee('Seance a venir')->assertSee('Seance passee');
    }

    public function test_le_detail_d_une_seance_est_complet(): void
    {
        $moi = $this->utilisateur('apprenant');
        [, $formateur] = $this->formateur(['name' => 'Awa Diop']);
        $salle = Salle::create(['nom' => 'Salle Alpha', 'capacite' => 30]);
        $s = $this->creerSession($this->formation('Cybersecurite pratique'), ['formateur_id' => $formateur->id, 'salle_id' => $salle->id, 'modalite' => 'distance', 'reference' => 'SES-2027-0001']);
        $this->seance($s, 3, 'Premiers pas');
        $this->inscrire($moi, $s);

        $this->actingAs($moi)->get('/mon-emploi-du-temps')->assertOk()
            ->assertSee('Cybersecurite pratique')->assertSee('Premiers pas')->assertSee('09:00 - 13:00')->assertSee('4 h')
            ->assertSee('Salle Alpha')->assertSee('Formateur : Awa Diop')->assertSee('Distanciel')->assertSee('SES-2027-0001');
    }

    public function test_les_sessions_sans_seances_apparaissent_dans_dates_a_preciser(): void
    {
        $moi = $this->utilisateur('apprenant');
        $debut = now()->addDays(4);
        $fin = now()->addDays(8);
        $s = $this->creerSession($this->formation('Formation sans calendrier'), ['date_debut' => $debut, 'date_fin' => $fin]);
        $this->inscrire($moi, $s);

        $this->actingAs($moi)->get('/mon-emploi-du-temps')->assertOk()->assertSee("Dates \u{00E0} pr\u{00E9}ciser")
            ->assertSee('Formation sans calendrier')->assertSee('du '.$debut->format('d/m/Y').' au '.$fin->format('d/m/Y'));
    }

    public function test_message_clair_sans_aucune_seance(): void
    {
        $this->actingAs($this->utilisateur('apprenant'))->get('/mon-emploi-du-temps')->assertOk()->assertSee("Aucune s\u{00E9}ance \u{00E0} venir pour le moment");
    }

    // ---------------- Export agenda (.ics) ----------------

    public function test_l_export_ics_ne_contient_que_mes_seances_et_respecte_le_format(): void
    {
        $moi = $this->utilisateur('apprenant');
        $autre = $this->utilisateur('apprenant');
        $f = $this->formation('Reseaux avances');
        $a = $this->creerSession($f, ['lieu' => 'Salle 1, batiment B']);
        $b = $this->creerSession($f);
        $theme = 'Intro, partie 1; avec caracteres speciaux';
        $s1 = $this->seance($a, 3, $theme);
        $this->seance($a, 4, null, '14:00:00', '16:30:00');
        $this->seance($b, 3, 'Seance de quelquun dautre');
        $this->inscrire($moi, $a);
        $this->inscrire($autre, $b);

        $reponse = $this->actingAs($moi)->get('/mon-emploi-du-temps/agenda.ics')->assertOk();
        $reponse->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $contenu = $reponse->getContent();

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $contenu);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $contenu);
        $this->assertSame(2, substr_count($contenu, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('DTSTART:'.Carbon::parse($s1->date)->format('Ymd').'T090000', $contenu);
        $this->assertStringContainsString('DTEND:'.Carbon::parse($s1->date)->format('Ymd').'T130000', $contenu);
        $this->assertStringContainsString('SUMMARY:Reseaux avances : Intro\\, partie 1\\; avec caracteres speciaux', $contenu);
        $this->assertStringContainsString('LOCATION:Salle 1\\, batiment B', $contenu);
        $this->assertStringNotContainsString('quelquun dautre', $contenu);
    }

    public function test_les_lignes_de_l_export_ne_depassent_pas_75_octets(): void
    {
        $moi = $this->utilisateur('apprenant');
        $s = $this->creerSession($this->formation());
        $this->seance($s, 3, str_repeat('Theorie generale et pratique avancee ', 8));
        $this->inscrire($moi, $s);

        $contenu = $this->actingAs($moi)->get('/mon-emploi-du-temps/agenda.ics')->getContent();

        foreach (explode("\r\n", $contenu) as $ligne) {
            $this->assertLessThanOrEqual(75, strlen($ligne));
        }
        $this->assertTrue(mb_check_encoding($contenu, 'UTF-8')); // aucun caractere accentue coupe en deux
    }

    // ---------------- Formateur ----------------

    public function test_le_formateur_ne_voit_que_les_seances_de_ses_sessions_avec_le_nombre_de_participants(): void
    {
        [$moi, $monProfil] = $this->formateur();
        [, $autreProfil] = $this->formateur();
        $f = $this->formation();
        $mienne = $this->creerSession($f, ['formateur_id' => $monProfil->id]);
        $autre = $this->creerSession($f, ['formateur_id' => $autreProfil->id]);
        $this->seance($mienne, 3, 'Ma seance');
        $this->seance($autre, 3, 'Seance dun collegue');
        $this->inscrire($this->utilisateur('apprenant'), $mienne);
        $this->inscrire($this->utilisateur('apprenant'), $mienne);
        $this->inscrire($this->utilisateur('apprenant'), $mienne, 'annulee');

        $this->actingAs($moi)->get('/formateur/emploi-du-temps')->assertOk()
            ->assertSee('Ma seance')->assertDontSee('Seance dun collegue')->assertSee('2 participant(s)');

        $contenu = $this->actingAs($moi)->get('/formateur/emploi-du-temps/agenda.ics')->assertOk()->getContent();
        $this->assertStringContainsString('Ma seance', $contenu);
        $this->assertStringNotContainsString('collegue', $contenu);
    }

    public function test_l_espace_formateur_est_reserve_aux_formateurs(): void
    {
        $this->actingAs($this->utilisateur('candidat'))->get('/formateur/emploi-du-temps')->assertForbidden();
        $this->actingAs($this->utilisateur('apprenant'))->get('/formateur/emploi-du-temps/agenda.ics')->assertForbidden();
    }

    public function test_un_formateur_sans_profil_voit_une_page_vide(): void
    {
        $this->actingAs($this->utilisateur('formateur'))->get('/formateur/emploi-du-temps')->assertOk()->assertSee("Aucune s\u{00E9}ance \u{00E0} venir");
    }

    // ---------------- Pages de session ----------------

    public function test_la_page_d_une_session_affiche_le_calendrier_pour_l_apprenant_et_le_formateur(): void
    {
        $apprenant = $this->utilisateur('apprenant');
        [$formateurUser, $profil] = $this->formateur();
        $s = $this->creerSession($this->formation(), ['formateur_id' => $profil->id]);
        $this->seance($s, 3, 'Seance de la page');
        $this->inscrire($apprenant, $s);

        $this->actingAs($apprenant)->get("/mes-formations/{$s->id}")->assertOk()->assertSee("Calendrier des s\u{00E9}ances")->assertSee('Seance de la page');
        $this->actingAs($formateurUser)->get("/formateur/sessions/{$s->id}")->assertOk()->assertSee("Calendrier des s\u{00E9}ances")->assertSee('Seance de la page');
    }

    public function test_les_liens_du_tableau_de_bord(): void
    {
        $apprenant = $this->utilisateur('apprenant');
        [$formateurUser, $profil] = $this->formateur();
        $this->inscrire($apprenant, $this->creerSession($this->formation(), ['formateur_id' => $profil->id]));

        $this->actingAs($apprenant)->get('/dashboard')->assertOk()->assertSee('Mon emploi du temps');
        $this->actingAs($formateurUser)->get('/dashboard')->assertOk()->assertSee('mon emploi du temps');
    }
}
