<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_has_a_navigable_route_for_each_module(): void
    {
        $originalEnvironment = config('app.env');
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');
        app(LocalPosIntegrationSeeder::class)->run();
        config(['app.env' => $originalEnvironment]);

        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $this->actingAs($operator)->get('/envax-pos-local-integration/dashboard')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('dashboard'));

        foreach ([
            'orders', 'inventory', 'purchases', 'suppliers', 'expenses', 'credit',
            'returns', 'customers', 'conversations', 'reports', 'users', 'settings',
        ] as $moduleKey) {
            $this->get("/envax-pos-local-integration/{$moduleKey}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('module-overview')
                    ->where('moduleKey', $moduleKey));
        }

        $this->get('/envax-pos-local-integration/pos')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('sales/pos'));
        $this->get('/envax-pos-local-integration/cash')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('cash/index'));
        $this->get('/envax-pos-local-integration/products')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('products/index'));
    }
}
