<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_session_requires_an_authenticated_user(): void
    {
        $this->getJson(route('api.session.show'))->assertUnauthorized();
    }

    public function test_api_session_returns_minimal_authenticated_identity(): void
    {
        $user = User::factory()->create(['name' => 'POS Operator']);

        $this->actingAs($user)->getJson(route('api.session.show'))
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.name', 'POS Operator')
            ->assertJsonMissingPath('user.password');
    }
}
