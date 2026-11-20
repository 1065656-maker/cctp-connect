<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create(['prenom' => 'Awa', 'nom' => 'Diop']);

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Prénom')->assertSee('Awa');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch('/profile', ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => 'test@example.com']);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Awa', $user->prenom);
        $this->assertSame('Diop', $user->nom);
        $this->assertSame('Awa Diop', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['prenom' => 'Awa', 'nom' => 'Diop', 'email' => $user->email])
            ->assertSessionHasNoErrors()->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_prenom_et_nom_obligatoires_dans_le_profil(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['prenom' => '', 'nom' => '', 'email' => $user->email])
            ->assertSessionHasErrors(['prenom', 'nom']);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->delete('/profile', ['password' => 'password']);

        $response->assertSessionHasNoErrors()->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/profile')->delete('/profile', ['password' => 'wrong-password']);

        $response->assertSessionHasErrorsIn('userDeletion', 'password')->assertRedirect('/profile');
        $this->assertNotNull($user->fresh());
    }
}
