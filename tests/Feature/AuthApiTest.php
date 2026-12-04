<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/auth';

    public function test_login_issues_a_token_and_me_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson(self::API.'/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'user' => ['id', 'name', 'email', 'is_active']]])
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.is_active', true);

        $this->assertTrue($user->tokens()->firstOrFail()->expires_at->isFuture());
        $this->withToken($response->json('data.token'))
            ->getJson(self::API.'/me')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_login_rejects_bad_credentials_and_inactive_accounts(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('existing-device')->plainTextToken;

        $this->postJson(self::API.'/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Identifiants invalides.');

        $user->forceFill(['is_active' => false])->save();

        $this->postJson(self::API.'/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Ce compte est désactivé.');

        $this->assertSame(1, $user->tokens()->count());
        $this->withToken($token)
            ->getJson(self::API.'/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'Ce compte est désactivé.');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('current-device')->plainTextToken;
        $otherToken = $user->createToken('other-device')->plainTextToken;

        $this->withToken($token)
            ->postJson(self::API.'/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Déconnexion réussie.');

        $this->assertSame(1, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/user')->assertOk();
    }

    public function test_authentication_routes_require_a_bearer_token_except_password_recovery(): void
    {
        $this->getJson(self::API.'/me')->assertUnauthorized();
        $this->postJson(self::API.'/logout')->assertUnauthorized();
        $this->postJson(self::API.'/password/forgot', ['email' => 'missing@example.com'])->assertOk();
    }

    public function test_forgot_password_sends_a_link_without_revealing_unknown_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this->postJson(self::API.'/password/forgot', ['email' => $user->email]);
        $response->assertOk()
            ->assertJsonPath('message', 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.');

        Notification::assertSentTo($user, ResetPassword::class);
        $notification = Notification::sent($user, ResetPassword::class)->first();
        $resetUrl = $notification->toMail($user)->actionUrl;
        $this->assertStringContainsString('/password-reset.html?', $resetUrl);
        parse_str((string) parse_url($resetUrl, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['token']);
        $this->assertSame($user->email, $query['email']);

        $this->postJson(self::API.'/password/forgot', ['email' => 'missing@example.com'])
            ->assertOk()
            ->assertJsonPath('message', $response->json('message'));
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_reset_password_rejects_invalid_tokens_and_revokes_all_existing_tokens_on_success(): void
    {
        $user = User::factory()->create();
        $existingToken = $user->createToken('existing-device')->plainTextToken;
        $resetToken = Password::createToken($user);

        $this->postJson(self::API.'/password/reset', [
            'email' => $user->email,
            'token' => 'invalid-token',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Le lien de réinitialisation est invalide ou expiré.');

        $this->assertSame(1, $user->tokens()->count());

        $this->postJson(self::API.'/password/reset', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk()
            ->assertJsonPath('message', 'Mot de passe réinitialisé. Vous pouvez vous connecter.');

        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->app['auth']->forgetGuards();
        $this->withToken($existingToken)->getJson('/api/user')->assertUnauthorized();
        $this->postJson(self::API.'/login', [
            'email' => $user->email,
            'password' => 'new-password',
        ])->assertOk();
    }

    public function test_reset_password_requires_a_confirmed_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson(self::API.'/password/reset', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
