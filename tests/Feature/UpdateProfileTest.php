<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Jean Dupont',
            'email' => 'jean.dupont@africeduc.org',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::User,
            'is_active' => true,
        ]);
    }

    public function test_user_can_update_name_and_email_successfully(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->patchJson('/api/users/me/profile', [
                'name' => 'Jean Marc Dupont',
                'email' => 'jean.marc@africeduc.org',
            ]);

        $response->assertOk()
            ->assertJsonPath('user.name', 'Jean Marc Dupont')
            ->assertJsonPath('user.email', 'jean.marc@africeduc.org');

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => 'Jean Marc Dupont',
            'email' => 'jean.marc@africeduc.org',
        ]);
    }

    public function test_user_cannot_use_email_already_taken_by_another_user_but_can_keep_own_email(): void
    {
        User::factory()->create([
            'email' => 'other@africeduc.org',
        ]);

        // Essai de prendre l'email d'un autre utilisateur -> Erreur 422
        $response = $this->actingAs($this->user, 'sanctum')
            ->patchJson('/api/users/me/profile', [
                'name' => 'Jean Dupont',
                'email' => 'other@africeduc.org',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Soumettre son propre email inchangé -> Succès 200
        $responseSuccess = $this->actingAs($this->user, 'sanctum')
            ->patchJson('/api/users/me/profile', [
                'name' => 'Jean Dupont Modifié',
                'email' => 'jean.dupont@africeduc.org',
            ]);

        $responseSuccess->assertOk()
            ->assertJsonPath('user.name', 'Jean Dupont Modifié')
            ->assertJsonPath('user.email', 'jean.dupont@africeduc.org');
    }

    public function test_password_change_fails_if_current_password_is_incorrect(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->patchJson('/api/users/me/profile', [
                'name' => 'Jean Dupont',
                'email' => 'jean.dupont@africeduc.org',
                'current_password' => 'WrongPassword123!',
                'new_password' => 'NewSuperPassword123!',
                'new_password_confirmation' => 'NewSuperPassword123!',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        // Vérifier que le mot de passe n'a pas changé
        $this->user->refresh();
        $this->assertTrue(Hash::check('Password123!', $this->user->password));
    }

    public function test_password_change_succeeds_if_current_password_is_correct_and_allows_relogin(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->patchJson('/api/users/me/profile', [
                'name' => 'Jean Dupont',
                'email' => 'jean.dupont@africeduc.org',
                'current_password' => 'Password123!',
                'new_password' => 'NewSuperPassword123!',
                'new_password_confirmation' => 'NewSuperPassword123!',
            ]);

        $response->assertOk();

        // Tenter de se connecter avec le nouveau mot de passe
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'jean.dupont@africeduc.org',
            'password' => 'NewSuperPassword123!',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure(['access_token', 'user']);
    }
}
