<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Shared setup for the /api/v1 feature suite (plan Phase 0).
 */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function actingAsApiUser(?User $user = null, array $abilities = ['user']): User
    {
        $user = $user ?: User::factory()->create();

        Sanctum::actingAs($user, $abilities);

        return $user;
    }

    protected function actingAsAdmin(): User
    {
        $user = User::factory()->create();
        Role::findOrCreate('Admin');
        $user->assignRole('Admin');

        Sanctum::actingAs($user, ['admin']);

        return $user;
    }

    /**
     * Every successful response uses the same envelope (plan §3.1); asserting
     * it once here keeps the individual tests about behaviour.
     */
    protected function assertSuccessEnvelope(TestResponse $response): void
    {
        $response->assertJsonStructure(['status', 'message', 'data', 'meta'])
            ->assertJsonPath('status', true);
    }

    protected function assertErrorEnvelope(TestResponse $response, string $code): void
    {
        $response->assertJsonStructure(['status', 'message', 'code', 'errors', 'data'])
            ->assertJsonPath('status', false)
            ->assertJsonPath('code', $code);
    }
}
