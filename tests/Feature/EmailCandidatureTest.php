<?php

namespace Tests\Feature;

use App\Mail\CandidatureStatutMail;
use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\EmailLog;
use App\Models\Formation;
use App\Models\Role;
use App\Models\SessionFormation;
use App\Models\User;
use App\Services\CandidatureMailer;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmailCandidatureTest extends TestCase
{
    use RefreshDatabase;

    private Formation $formation;
    private User $candidat;
    private static int $compteur = 90000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
        $this->formation = Formation::create([
            'categorie_id' => $categorie->id, 'titre' => 'Reseaux avances', 'slug' => 'reseaux-avances',
            'statut' => 'publiee', 'description' => 'Texte',
        ]);
        $this->candidat = $this->utilisateur('candidat', ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'awa@example.com']);
    }

    private function utilisateur(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(['statut' => 'actif'] + $attrs);
        $user->roles()->attach(Role::where('code', $role)->value('id'));

        return $user;
    }

    private function candidature(string $statut, ?User $candidat = null): Candidature
    {
        return Candidature::create([
            'user_id' => ($candidat ?? $this->candidat)->id, 'formation_id' => $this->formation->id, 'statut' => $statut,
            'numero_dossier' => sprintf('CCTP-2026-%05d', ++self::$compteur), 'motivation' => 'Motivation', 'soumise_le' => now(),
        ]);
    }

    private function changer(Candidature $c, string $statut, array $extra = [], ?User $par = null)
    {
        return $this->actingAs($par ?? $this->utilisateur('gestionnaire'))
            ->patch("/admin/candidatures/{$c->id}/statut", ['statut' => $statut] + $extra);
    }

    public function test_la_soumission_envoie_un_email_de_confirmation(): void
    {
        Mail::fake();
        $c = Candidature::create(['user_id' => $this->candidat->id, 'formation_id' => $this->formation->id, 'statut' => 'brouillon', 'motivation' => 'Je souhaite suivre cette formation.']);
        foreach (['piece_identite', 'diplome'] as $type) {
            $this->actingAs($this->candidat)->post("/candidatures/{$c->id}/documents", [
                'type' => $type, 'fichier' => UploadedFile::fake()->create("$type.pdf", 50, 'application/pdf'),
            ]);
        }

        $this->actingAs($this->candidat)->post("/candidatures/{$c->id}/soumettre")->assertSessionHasNoErrors();

        Mail::assertSent(CandidatureStatutMail::class, 1);
        Mail::assertSent(CandidatureStatutMail::class, function (CandidatureStatutMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('awa@example.com')
                && $mail->hasSubject('Votre candidature a bien été reçue')
                && str_contains($html, 'Awa Diop')
                && str_contains($html, 'Reseaux avances')
                && preg_match('/CCTP-\d{4}-\d{5}/', $html) === 1
                && str_contains($html, 'Soumise');
        });
        $this->assertDatabaseHas('email_logs', ['candidature_id' => $c->id, 'evenement' => 'soumise', 'destinataire' => 'awa@example.com', 'statut_envoi' => 'envoye']);
    }

    public function test_chaque_changement_de_statut_envoie_l_email_adapte(): void
    {
        Mail::fake();
        $cas = [
            'en_examen' => ['soumise', "Votre candidature est en cours d'examen"],
            'acceptee' => ['en_examen', 'Votre candidature est acceptée'],
            'refusee' => ['en_examen', 'Réponse à votre candidature'],
            'liste_attente' => ['en_examen', "Votre candidature est en liste d'attente"],
            'complement' => ['en_examen', 'Complément de dossier demandé'],
        ];

        foreach ($cas as $cible => [$depart, $sujet]) {
            $c = $this->candidature($depart);
            $this->changer($c, $cible, $cible === 'complement' ? ['message_complement' => 'Merci de fournir un diplome lisible'] : [])
                ->assertSessionHasNoErrors();

            Mail::assertSent(CandidatureStatutMail::class, fn ($m) => $m->hasTo('awa@example.com') && $m->hasSubject($sujet));
            $this->assertDatabaseHas('email_logs', ['candidature_id' => $c->id, 'evenement' => $cible, 'statut_envoi' => 'envoye']);
        }

        Mail::assertSent(CandidatureStatutMail::class, 5);
    }

    public function test_le_message_de_complement_est_joint_seulement_a_l_email_de_complement(): void
    {
        Mail::fake();
        $c = $this->candidature('en_examen');
        $this->changer($c, 'complement', ['message_complement' => 'Merci de fournir un diplome lisible']);

        Mail::assertSent(CandidatureStatutMail::class, fn ($m) => str_contains($m->render(), 'Merci de fournir un diplome lisible'));

        // Les observations internes ne sont jamais jointes
        $c2 = $this->candidature('en_examen');
        $c2->update(['observations_internes' => 'NOTE INTERNE CONFIDENTIELLE']);
        $this->changer($c2, 'acceptee');
        Mail::assertNotSent(CandidatureStatutMail::class, fn ($m) => str_contains($m->render(), 'NOTE INTERNE CONFIDENTIELLE'));
    }

    public function test_l_inscription_confirmee_envoie_un_email_et_l_annulation_n_en_envoie_pas(): void
    {
        Mail::fake();
        $c = $this->candidature('acceptee');
        $session = SessionFormation::create([
            'formation_id' => $this->formation->id, 'capacite_max' => 5, 'statut' => 'ouverte',
            'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(10)->addHours(3),
        ]);
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->actingAs($gestionnaire)->post("/admin/candidatures/{$c->id}/inscrire", ['session_id' => $session->id])->assertSessionHasNoErrors();
        Mail::assertSent(CandidatureStatutMail::class, 1);
        Mail::assertSent(CandidatureStatutMail::class, fn ($m) => $m->hasSubject('Votre inscription est confirmée'));

        $inscription = \App\Models\Inscription::first();
        $this->actingAs($gestionnaire)->patch("/admin/inscriptions/{$inscription->id}/annuler");
        Mail::assertSent(CandidatureStatutMail::class, 1); // toujours un seul : l'annulation n'envoie pas d'email
    }

    public function test_aucun_doublon_pour_un_meme_evenement(): void
    {
        Mail::fake();
        $c = $this->candidature('acceptee');
        $service = app(CandidatureMailer::class);

        $premier = $service->notifier($c->fresh(), 'acceptee');
        $second = $service->notifier($c->fresh(), 'acceptee');

        $this->assertNotNull($premier);
        $this->assertNull($second);
        $this->assertSame(1, EmailLog::count());
        Mail::assertSent(CandidatureStatutMail::class, 1);
    }

    public function test_un_double_clic_administrateur_ne_double_pas_l_email(): void
    {
        Mail::fake();
        $c = $this->candidature('en_examen');
        $gestionnaire = $this->utilisateur('gestionnaire');

        $this->changer($c, 'acceptee', [], $gestionnaire);
        $this->changer($c, 'acceptee', [], $gestionnaire)->assertSessionHasErrors('statut'); // transition refusée

        Mail::assertSent(CandidatureStatutMail::class, 1);
        $this->assertSame(1, EmailLog::count());
    }

    public function test_un_echec_d_envoi_est_journalise_sans_casser_la_requete(): void
    {
        $c = $this->candidature('en_examen');
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Serveur SMTP indisponible'));

        $this->changer($c, 'acceptee')->assertSessionHasNoErrors(); // la décision est enregistrée malgré l'échec

        $this->assertSame('acceptee', $c->fresh()->statut);
        $log = EmailLog::first();
        $this->assertSame('echoue', $log->statut_envoi);
        $this->assertSame(1, $log->tentatives);
        $this->assertStringContainsString('Serveur SMTP indisponible', $log->erreur);
    }

    public function test_un_envoi_echoue_peut_etre_relance_par_l_administration(): void
    {
        Mail::fake();
        $c = $this->candidature('acceptee');
        $log = EmailLog::create([
            'candidature_id' => $c->id, 'user_id' => $c->user_id, 'evenement' => 'acceptee',
            'cle_unique' => $c->id.':acceptee:1', 'destinataire' => 'awa@example.com',
            'sujet' => 'Votre candidature est acceptée', 'statut_envoi' => 'echoue',
            'tentatives' => 3, 'erreur' => 'Serveur SMTP indisponible',
        ]);

        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/emails/{$log->id}/reessayer")->assertSessionHasNoErrors();

        Mail::assertSent(CandidatureStatutMail::class, 1);
        $log->refresh();
        $this->assertSame('envoye', $log->statut_envoi);
        $this->assertSame(4, $log->tentatives);
        $this->assertNull($log->erreur);
    }

    public function test_un_email_deja_envoye_ne_peut_pas_etre_relance(): void
    {
        Mail::fake();
        $c = $this->candidature('en_examen');
        $this->changer($c, 'acceptee');
        $log = EmailLog::first();

        $this->actingAs($this->utilisateur('gestionnaire'))->post("/admin/emails/{$log->id}/reessayer")->assertSessionHasErrors('email');

        Mail::assertSent(CandidatureStatutMail::class, 1);
    }

    public function test_controle_d_acces_au_journal(): void
    {
        $c = $this->candidature('en_examen');
        Mail::fake();
        $this->changer($c, 'acceptee');
        $log = EmailLog::first();

        auth()->logout(); // après actingAs, on redevient visiteur
        $this->get('/admin/emails')->assertRedirect('/login');
        $this->actingAs($this->utilisateur('candidat'))->get('/admin/emails')->assertForbidden();
        $this->actingAs($this->utilisateur('formateur'))->get('/admin/emails')->assertForbidden();
        $this->actingAs($this->utilisateur('candidat'))->post("/admin/emails/{$log->id}/reessayer")->assertForbidden();

        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/emails')
            ->assertOk()->assertSee('awa@example.com')->assertSee('Votre candidature est acceptée');
    }

    public function test_le_journal_ne_contient_pas_le_contenu_des_emails(): void
    {
        Mail::fake();
        $c = $this->candidature('en_examen');
        $this->changer($c, 'complement', ['message_complement' => 'TEXTE CONFIDENTIEL DU COMPLEMENT']);

        $this->actingAs($this->utilisateur('gestionnaire'))->get('/admin/emails')->assertOk()->assertDontSee('TEXTE CONFIDENTIEL DU COMPLEMENT');
        $this->assertStringNotContainsString('TEXTE CONFIDENTIEL', json_encode(EmailLog::first()->toArray()));
    }

    public function test_les_coordonnees_du_centre_ne_sont_jamais_inventees(): void
    {
        $c = $this->candidature('acceptee')->load('user', 'formation');

        config(['cctp.contact' => ['adresse' => null, 'telephone' => null, 'email' => null, 'horaires' => null]]);
        $this->assertStringContainsString('Coordonnées à confirmer', (new CandidatureStatutMail($c, 'acceptee'))->render());

        config(['cctp.contact' => ['email' => 'contact@cctp.test', 'telephone' => '+221 00 000 00 00']]);
        $html = (new CandidatureStatutMail($c, 'acceptee'))->render();
        $this->assertStringContainsString('contact@cctp.test', $html);
        $this->assertStringContainsString('+221 00 000 00 00', $html);
    }

    public function test_les_sept_evenements_ont_un_modele_complet(): void
    {
        $evenements = config('emails.evenements');

        $this->assertSame(
            ['soumise', 'en_examen', 'acceptee', 'refusee', 'complement', 'liste_attente', 'inscription_confirmee'],
            array_keys($evenements),
        );
        foreach ($evenements as $evenement) {
            $this->assertNotEmpty($evenement['sujet']);
            $this->assertNotEmpty($evenement['titre']);
            $this->assertNotEmpty($evenement['message']);
        }
    }
}
