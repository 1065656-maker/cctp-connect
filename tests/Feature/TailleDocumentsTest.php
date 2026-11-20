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

/**
 * Limite de 5 Mo par pièce justificative, avec de VRAIS fichiers (contenu réel, taille exacte) :
 * le type est contrôlé sur le contenu et non sur l'extension ou le type annoncé par le navigateur.
 */
class TailleDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $candidat;
    private Candidature $candidature;
    private array $temporaires = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $categorie = Categorie::create(['nom' => 'Info', 'slug' => 'info']);
        $formation = Formation::create(['categorie_id' => $categorie->id, 'titre' => 'F', 'slug' => 'f', 'statut' => 'publiee', 'description' => 'T']);
        $this->candidat = User::factory()->create(['statut' => 'actif']);
        $this->candidature = Candidature::create(['user_id' => $this->candidat->id, 'formation_id' => $formation->id, 'statut' => 'brouillon']);
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaires as $chemin) {
            @unlink($chemin);
        }
        parent::tearDown();
    }

    private function fichier(string $nom, string $contenu): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'cctp');
        file_put_contents($chemin, $contenu);
        $this->temporaires[] = $chemin;

        return new UploadedFile($chemin, $nom, null, null, true);
    }

    /** PDF dont l'en-tête est réel, complété jusqu'à la taille exacte demandée (en octets). */
    private function pdf(int $octets, string $nom = 'piece.pdf'): UploadedFile
    {
        return $this->fichier($nom, '%PDF-1.4'.str_repeat(' ', $octets - 8));
    }

    private function envoyer(UploadedFile $fichier, string $type = 'piece_identite')
    {
        return $this->actingAs($this->candidat)->post("/candidatures/{$this->candidature->id}/documents", ['type' => $type, 'fichier' => $fichier]);
    }

    public function test_un_pdf_de_4_mo_est_accepte(): void
    {
        $this->envoyer($this->pdf(4 * 1024 * 1024))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->candidature->documents()->count());
    }

    public function test_un_pdf_de_exactement_5_mo_est_accepte(): void
    {
        $this->envoyer($this->pdf(5 * 1024 * 1024))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->candidature->documents()->count());
    }

    public function test_un_octet_de_trop_est_refuse_avec_un_message_clair(): void
    {
        $this->envoyer($this->pdf(5 * 1024 * 1024 + 1))->assertSessionHasErrors(['fichier' => 'Fichier trop volumineux : la limite est de 5 Mo par fichier.']);
        $this->assertSame(0, $this->candidature->documents()->count());
    }

    public function test_un_pdf_de_6_mo_est_refuse(): void
    {
        $this->envoyer($this->pdf(6 * 1024 * 1024))->assertSessionHasErrors('fichier');
        $this->assertSame(0, $this->candidature->documents()->count());
    }

    public function test_formats_autorises_reconnus_sur_le_contenu(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

        $this->envoyer($this->fichier('photo.png', $png), 'diplome')->assertSessionHasNoErrors();
        $this->envoyer($this->pdf(2048), 'cv')->assertSessionHasNoErrors();
        $this->assertSame(2, $this->candidature->documents()->count());
    }

    public function test_un_faux_pdf_dont_le_contenu_n_est_pas_un_pdf_est_refuse(): void
    {
        // Extension .pdf mais contenu texte : le type réel est vérifié, pas le nom
        $this->envoyer($this->fichier('faux.pdf', "Ceci n'est pas un PDF"))->assertSessionHasErrors('fichier');
        // Exécutable Windows renommé en .pdf
        $this->envoyer($this->fichier('virus.pdf', 'MZ'.str_repeat("\0", 200)))->assertSessionHasErrors('fichier');
        $this->assertSame(0, $this->candidature->documents()->count());
    }

    public function test_formats_non_autorises_refuses(): void
    {
        foreach (['script.php', 'macro.docm', 'archive.zip', 'page.html', 'image.svg'] as $nom) {
            $this->envoyer($this->fichier($nom, '<?php echo 1;'))->assertSessionHasErrors('fichier');
        }
        $this->assertSame(0, $this->candidature->documents()->count());
    }

    public function test_les_pieces_sont_stockees_hors_du_dossier_public(): void
    {
        $this->envoyer($this->pdf(2048))->assertSessionHasNoErrors();
        $document = $this->candidature->documents()->first();

        Storage::disk('local')->assertExists($document->chemin_prive);
        $this->assertFileDoesNotExist(public_path('storage/'.$document->chemin_prive));
        $this->assertFileDoesNotExist(public_path($document->chemin_prive));
        $this->assertStringNotContainsString('piece.pdf', $document->chemin_prive); // nom aléatoire
    }

    public function test_un_autre_justificatif_facultatif_est_propose(): void
    {
        $this->actingAs($this->candidat)->get("/candidatures/{$this->candidature->id}")
            ->assertOk()->assertSee('Autre justificatif')->assertSee('5 Mo maximum par fichier');

        $this->envoyer($this->pdf(2048), 'autre_justificatif')->assertSessionHasNoErrors();
    }
}
