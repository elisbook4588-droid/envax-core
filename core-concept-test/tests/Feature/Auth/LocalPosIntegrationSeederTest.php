<?php

namespace Tests\Feature\Auth;

use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocalPosIntegrationSeederTest extends TestCase
{
    use RefreshDatabase;

    private mixed $originalEnvironment = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalEnvironment = config('app.env');
    }

    protected function tearDown(): void
    {
        config(['app.env' => $this->originalEnvironment]);
        parent::tearDown();
    }

    public function test_local_only_seed_creates_a_verified_operator_and_related_fixture_data_idempotently(): void
    {
        $originalEnvironment = config('app.env');
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');

        $seeder = app(LocalPosIntegrationSeeder::class);
        $seeder->run();
        $seeder->run();

        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $this->assertNotNull($operator->email_verified_at);
        $this->assertNotNull($operator->currentTeam);
        $this->assertTrue($operator->belongsToTeam($operator->currentTeam));
        $this->assertSame('POS Integration Local (FICTICIO)', $operator->name);
        $this->assertTrue($operator->hasPermission('orders.create'));
        $this->assertTrue($operator->hasPermission('cash.sessions.view'));
        $this->assertTrue($operator->hasPermission('cash.movements.create'));
        $this->assertTrue($operator->hasPermission('cash.expenses.create'));
        $this->assertFalse($operator->hasPermission('cash.expenses.approve'));
        $supervisor = User::where('email', 'caja-supervisor@envax.local')->firstOrFail();
        $this->assertTrue($supervisor->hasPermission('cash.expenses.approve'));
        $this->assertTrue($supervisor->hasPermission('cash.counts.approve'));
        $this->assertFalse($supervisor->hasPermission('cash.expenses.create'));
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('stock_balances', 1);
        $this->assertSame(1, EloquentProduct::where('sku', 'ENVAX-LOCAL-VASO-7OZ')->count());
        $this->assertSame(1, DB::table('organization_user')->where('user_id', $operator->id)->count());
        config(['app.env' => $originalEnvironment]);
    }

    public function test_local_fixture_seeder_refuses_non_local_environments(): void
    {
        $originalEnvironment = config('app.env');
        config(['app.env' => 'production']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');

        try {
            app(LocalPosIntegrationSeeder::class)->run();
            $this->fail('Production environment must reject local fixtures.');
        } catch (\RuntimeException) {
            $this->assertTrue(true);
        } finally {
            config(['app.env' => $originalEnvironment]);
        }
    }
}
