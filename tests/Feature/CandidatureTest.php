<?php

namespace Tests\Feature;

use App\Models\Candidature;
use App\Models\Categorie;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidatureTest extends TestCase
{
    use RefreshDatabase;

    private Categorie $categorie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
    }

    private function user(): User
    {
        return User::factory()->create(['statut' => 'actif']);
    }

    private function formation(string $slug = 'f-un', string $statut = 'publiee'): Formation
    {
        return Formation::create([
            'categorie_id' => $this->categorie->id, 'titre' => 'Formation '.$slug,
            'slug' => $slug, 'statut' => $statut, 'description' => 'Texte',
        ]);
    }

    private function brouillon(User $user, ?Formation $formation = null): Candidature
    {
        return Candidature::create([
            'user_id' => $user->id, 'formation_id' => ($formation ?? $this->formation())->id, 'statut' => 'brouillon',
        ]);
    }

    private function pdf(string $nom = 'piece.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nom, 100, 'application/pdf');
    }

    public function test_visiteur_redirige_vers_la_connexion(): void
    {
        $this->get('/candidatures')->assertRedirect('/login');
    }

    public function test_demarrer_une_candidature_sur_une_formation_publiee(): void
    {
        $user = $this->user();
        $f = $this->formation();

        $this->actingAs($user)->post("/formations/{$f->slug}/candidater")->assertRedirect();

        $this->assertDatabaseHas('candidatures', ['user_id' => $user->id, 'formation_id' => $f->id, 'statut' => 'brouillon']);
    }

    public function test_pas_de_candidature_sur_une_formation_non_publiee(): void
    {
        $f = $this->formation('cachee', 'brouillon');

        $this->actingAs($this->user())->post("/formations/{$f->slug}/candidater")->assertNotFound();
        $this->assertSame(0, Candidature::count());
    }

    public function test_pas_de_doublon_pour_la_meme_formation(): void
    {
        $user = $this->user();
        $f = $this->formation();

        $this->actingAs($user)->post("/formations/{$f->slug}/candidater");
        $this->actingAs($user)->post("/formations/{$f->slug}/candidater");

        $this->assertSame(1, Candidature::count());
    }

    public function test_televersement_valide_stocke_le_fichier_en_prive(): void
    {
        $user = $this->user();
        $c = $this->brouillon($user);

        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", ['type' => 'cv', 'fichier' => $this->pdf('cv.pdf')])
            ->assertSessionHasNoErrors();

        $document = $c->documents()->first();
        $this->assertNotNull($document);
        Storage::disk('local')->assertExists($document->chemin_prive);
        $this->assertSame(64, strlen($document->hash_sha256));
        $this->assertStringNotContainsString('cv.pdf', $document->chemin_prive); // nom aléatoire sur le disque
    }

    public function test_formats_et_tailles_interdits_sont_refuses(): void
    {
        $user = $this->user();
        $c = $this->brouillon($user);

        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", [
            'type' => 'cv', 'fichier' => UploadedFile::fake()->create('script.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('fichier');

        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", [
            'type' => 'cv', 'fichier' => UploadedFile::fake()->create('gros.pdf', 6000, 'application/pdf'),
        ])->assertSessionHasErrors('fichier');

        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", [
            'type' => 'type_inconnu', 'fichier' => $this->pdf(),
        ])->assertSessionHasErrors('type');

        $this->assertSame(0, $c->documents()->count());
    }

    public function test_un_autre_utilisateur_ne_voit_ni_le_dossier_ni_les_pieces(): void
    {
        $proprietaire = $this->user();
        $c = $this->brouillon($proprietaire);
        $this->actingAs($proprietaire)->post("/candidatures/{$c->id}/documents", ['type' => 'cv', 'fichier' => $this->pdf()]);
        $document = $c->documents()->first();

        $autre = $this->user();
        $this->actingAs($autre)->get("/candidatures/{$c->id}")->assertForbidden();
        $this->actingAs($autre)->get("/candidatures/{$c->id}/documents/{$document->id}")->assertForbidden();
        $this->actingAs($autre)->delete("/candidatures/{$c->id}/documents/{$document->id}")->assertForbidden();

        $this->actingAs($proprietaire)->get("/candidatures/{$c->id}/documents/{$document->id}")->assertOk();
    }

    public function test_un_document_d_une_autre_candidature_donne_404(): void
    {
        $user = $this->user();
        $a = $this->brouillon($user, $this->formation('f-a'));
        $b = $this->brouillon($user, $this->formation('f-b'));
        $this->actingAs($user)->post("/candidatures/{$a->id}/documents", ['type' => 'cv', 'fichier' => $this->pdf()]);
        $document = $a->documents()->first();

        $this->actingAs($user)->get("/candidatures/{$b->id}/documents/{$document->id}")->assertNotFound();
    }

    public function test_soumission_refusee_si_dossier_incomplet(): void
    {
        $user = $this->user();
        $c = $this->brouillon($user);

        $this->actingAs($user)->post("/candidatures/{$c->id}/soumettre")->assertSessionHasErrors(['motivation', 'documents']);

        $this->assertSame('brouillon', $c->fresh()->statut);
    }

    public function test_soumission_complete_attribue_un_numero_de_dossier_puis_verrouille(): void
    {
        $user = $this->user();
        $c = $this->brouillon($user);

        $this->actingAs($user)->put("/candidatures/{$c->id}", ['motivation' => 'Je souhaite suivre cette formation.']);
        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", ['type' => 'piece_identite', 'fichier' => $this->pdf('id.pdf')]);
        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", ['type' => 'diplome', 'fichier' => $this->pdf('di.pdf')]);

        $this->actingAs($user)->post("/candidatures/{$c->id}/soumettre")->assertSessionHasNoErrors();

        $c->refresh();
        $this->assertSame('soumise', $c->statut);
        $this->assertMatchesRegularExpression('/^CCTP-\d{4}-\d{5}$/', $c->numero_dossier);

        // Dossier verrouillé après soumission
        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", ['type' => 'cv', 'fichier' => $this->pdf()])->assertForbidden();
        $this->actingAs($user)->put("/candidatures/{$c->id}", ['motivation' => 'Modif'])->assertForbidden();
    }

    public function test_remplacer_une_piece_supprime_l_ancienne(): void
    {
        $user = $this->user();
        $c = $this->brouillon($user);

        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", ['type' => 'cv', 'fichier' => $this->pdf('v1.pdf')]);
        $ancien = $c->documents()->first()->chemin_prive;
        $this->actingAs($user)->post("/candidatures/{$c->id}/documents", ['type' => 'cv', 'fichier' => $this->pdf('v2.pdf')]);

        $this->assertSame(1, $c->documents()->count());
        Storage::disk('local')->assertMissing($ancien);
    }
}
