<?php

namespace Tests\Feature\Warehouse;

use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $originalEnvironment = config('app.env');
        config(['app.env' => 'local']);
        putenv('ENVAX_LOCAL_POS_PASSWORD=local-only-test-password');
        app(LocalPosIntegrationSeeder::class)->run();
        config(['app.env' => $originalEnvironment]);
    }

    public function test_catalog_returns_real_product_stock_and_active_prices_for_the_signed_in_site(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();

        $this->actingAs($operator)->getJson('/api/v1/warehouse/products?q=VASO')
            ->assertOk()
            ->assertJsonPath('products.0.sku', 'ENVAX-LOCAL-VASO-7OZ')
            ->assertJsonPath('products.0.stock_on_hand', 25)
            ->assertJsonPath('products.0.stock_available', 25)
            ->assertJsonPath('products.0.prices.0.minimum_quantity', 1)
            ->assertJsonPath('products.0.prices.0.unit_price', 4500)
            ->assertJsonPath('products.0.prices.0.currency', 'COP');
    }

    public function test_catalog_rejects_organization_or_site_context_supplied_by_the_browser(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();

        $this->actingAs($operator)->getJson('/api/v1/warehouse/products?site_id=999')
            ->assertUnprocessable();
    }

    public function test_product_catalog_page_is_available_inside_the_current_team(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();

        $this->actingAs($operator)->get('/envax-pos-local-integration/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('products/index'));
    }
}
