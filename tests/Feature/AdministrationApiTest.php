<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/interne/administration';

    public function test_administration_api_requires_authentication(): void
    {
        $this->getJson(self::API.'/users')->assertUnauthorized();
        $this->postJson(self::API.'/login')->assertNotFound();
    }

    public function test_deactivating_a_user_revokes_tokens_and_blocks_authenticated_requests(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create();
        config(['administration.super_admin_id' => $admin->id]);
        $userToken = $user->createToken('test-device')->plainTextToken;
        $adminToken = $admin->createToken('admin-device')->plainTextToken;

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($user->fresh()->is_active);
        $this->withToken($userToken)->getJson('/api/user')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $admin->id);
        $this->app['auth']->forgetGuards();

        $response = $this->withToken($adminToken)
            ->putJson(self::API."/users/{$user->id}", ['is_active' => false]);
        $response->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)
            ->getJson(self::API.'/users?is_active=0')
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id, 'is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->withToken($userToken)->getJson('/api/user')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->actingAs($user->fresh(), 'web')
            ->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'Ce compte est désactivé.');
    }

    public function test_authenticated_user_without_permission_cannot_access_administration(): void
    {
        config(['administration.super_admin_id' => null]);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson(self::API.'/users')
            ->assertForbidden();
    }

    public function test_super_admin_can_exercise_administration_endpoints(): void
    {
        $admin = User::factory()->create();
        config(['administration.super_admin_id' => $admin->id]);
        $this->actingAs($admin, 'sanctum');

        $this->getJson(self::API.'/users')->assertOk();
        $this->getJson(self::API.'/groups')->assertOk();
        $this->getJson(self::API.'/permissions')->assertOk();
        $this->getJson(self::API.'/settings')->assertOk();

        $userId = $this->postJson(self::API.'/users', [
            'name' => 'Administration Test',
            'email' => 'administration-test@example.com',
            'password' => 'password-123',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'administration-test@example.com')
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $this->putJson(self::API."/users/{$userId}", [
            'name' => 'Utilisateur Modifié',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Utilisateur Modifié');

        $groupId = $this->postJson(self::API.'/groups', [
            'name' => 'groupe-test',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'groupe-test')
            ->json('data.id');

        $this->putJson(self::API."/groups/{$groupId}", [
            'name' => 'groupe-modifie',
        ])->assertOk()
            ->assertJsonPath('data.name', 'groupe-modifie');

        $this->putJson(self::API."/groups/{$groupId}/permissions", [
            'permission_ids' => [],
        ])->assertOk();

        $this->putJson(self::API.'/settings', [
            'settings' => ['maintenance_mode' => true],
        ])->assertOk();
        $this->assertDatabaseHas('administration_settings', ['key' => 'maintenance_mode']);

        $this->deleteJson(self::API."/users/{$userId}")->assertOk();
        $this->deleteJson(self::API."/groups/{$groupId}")->assertOk();
    }
}
