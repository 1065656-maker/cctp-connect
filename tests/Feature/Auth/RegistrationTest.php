<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $extra = []): array
    {
        return array_merge([
            'prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'awa@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ], $extra);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Prénom')->assertSee('Nom');
    }

    public function test_new_users_can_register_with_separate_first_and_last_names(): void
    {
        $this->seed(RoleSeeder::class);

        $response = $this->post('/register', $this->donnees());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'awa@example.com')->first();
        $this->assertSame('Awa', $user->prenom);
        $this->assertSame('Diop', $user->nom);
        $this->assertSame('Awa Diop', $user->name); // nom complet recomposé
        $this->assertTrue($user->hasRole('candidat'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_prenom_et_nom_sont_obligatoires(): void
    {
        $this->post('/register', $this->donnees(['prenom' => '']))->assertSessionHasErrors('prenom');
        $this->post('/register', $this->donnees(['nom' => '']))->assertSessionHasErrors('nom');
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_caracteres_invalides_refuses(): void
    {
        $this->post('/register', $this->donnees(['prenom' => '<script>alert(1)</script>']))->assertSessionHasErrors('prenom');
        $this->post('/register', $this->donnees(['nom' => 'Diop123']))->assertSessionHasErrors('nom');
        $this->assertSame(0, User::count());
    }

    public function test_noms_avec_accents_apostrophes_et_tirets_acceptes(): void
    {
        $this->post('/register', $this->donnees(['prenom' => 'Marie-Hélène', 'nom' => "N'Diaye"]))->assertSessionHasNoErrors();

        $this->assertSame("Marie-Hélène N'Diaye", User::first()->name);
    }

    public function test_un_visiteur_ne_peut_pas_se_donner_un_role(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post('/register', $this->donnees(['role' => 'super_admin', 'statut' => 'desactive']));

        // On cible le compte créé par l'inscription : le seeder peut aussi avoir créé le super administrateur du .env
        $user = User::where('email', 'awa@example.com')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->hasRole('admin'));
        $this->assertTrue($user->hasRole('candidat'));
        $this->assertSame('actif', $user->fresh()->statut);
    }
}
