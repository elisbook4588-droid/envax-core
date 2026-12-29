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

    public function test_commercial_profile_saves_tax_packaging_categories_and_audits_the_change(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();

        $this->actingAs($operator)->putJson('/api/v1/warehouse/products/ENVAX-LOCAL-VASO-7OZ/commercial-profile', [
            'brand' => 'Marca ficticia',
            'categories' => ['Desechables', 'Vasos'],
            'tax_code' => 'IVA',
            'tax_rate_percent' => 19,
            'tax_included' => true,
            'low_stock_threshold' => 20,
            'packaging_units' => [
                ['code' => 'UN', 'label' => 'Unidad', 'factor' => 1, 'barcode' => 'GTIN-FICTICIO-UN', 'is_base' => true],
                ['code' => 'CJ50', 'label' => 'Caja x 50', 'factor' => 50, 'barcode' => 'GTIN-FICTICIO-CJ50', 'is_base' => false],
            ],
        ])->assertOk()
            ->assertJsonPath('product.brand', 'Marca ficticia')
            ->assertJsonPath('product.tax_rate_percent', 19)
            ->assertJsonPath('product.packaging_units.1.factor', 50);

        $this->assertDatabaseHas('products', [
            'sku' => 'ENVAX-LOCAL-VASO-7OZ', 'brand' => 'Marca ficticia',
            'low_stock_threshold' => 20,
        ]);
        $this->assertDatabaseHas('product_tax_rules', [
            'organization_id' => $operator->organization_id,
            'site_id' => $operator->current_site_id,
            'tax_code' => 'IVA', 'tax_rate_percent' => 19, 'tax_included' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'catalog.product_profile.updated',
            'subject_reference' => 'ENVAX-LOCAL-VASO-7OZ',
            'user_id' => $operator->id,
        ]);

        $this->actingAs($operator)->getJson('/api/v1/warehouse/products?q=Marca%20ficticia')
            ->assertOk()
            ->assertJsonPath('products.0.categories.0', 'Desechables')
            ->assertJsonPath('products.0.tax_code', 'IVA')
            ->assertJsonPath('products.0.packaging_units.1.code', 'CJ50');
    }

    public function test_commercial_profile_rejects_packaging_without_exactly_one_base_unit(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();

        $this->actingAs($operator)->putJson('/api/v1/warehouse/products/ENVAX-LOCAL-VASO-7OZ/commercial-profile', [
            'brand' => null,
            'categories' => [],
            'tax_code' => null,
            'tax_rate_percent' => null,
            'tax_included' => null,
            'low_stock_threshold' => null,
            'packaging_units' => [
                ['code' => 'CJ50', 'label' => 'Caja x 50', 'factor' => 50, 'barcode' => null, 'is_base' => false],
            ],
        ])->assertUnprocessable()->assertJsonPath('error', 'invalid_base_unit');
    }
}
