<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Route::middleware(['web', 'auth', 'role:admin'])->get('/_test/admin', fn () => 'ok');
    }

    private function userWithRole(string $code, string $statut = 'actif'): User
    {
        $user = User::factory()->create(['statut' => $statut]);
        $user->roles()->attach(Role::where('code', $code)->value('id'));

        return $user;
    }

    public function test_visiteur_non_connecte_est_redirige(): void
    {
        $this->get('/_test/admin')->assertRedirect('/login');
    }

    public function test_candidat_ne_peut_pas_acceder_a_une_route_admin(): void
    {
        $this->actingAs($this->userWithRole('candidat'))->get('/_test/admin')->assertForbidden();
    }

    public function test_admin_peut_acceder(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/_test/admin')->assertOk();
    }

    public function test_super_admin_passe_partout(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))->get('/_test/admin')->assertOk();
    }

    public function test_compte_desactive_est_refuse(): void
    {
        // Un compte désactivé est déconnecté dès la requête (middleware) : il est renvoyé vers la connexion
        $this->actingAs($this->userWithRole('admin', 'desactive'))->get('/_test/admin')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_permission_serveur_via_gate(): void
    {
        $gestionnaire = $this->userWithRole('gestionnaire');
        $formateur = $this->userWithRole('formateur');

        $this->assertTrue($gestionnaire->can('candidatures.decider'));
        $this->assertFalse($formateur->can('candidatures.decider'));
    }
}
