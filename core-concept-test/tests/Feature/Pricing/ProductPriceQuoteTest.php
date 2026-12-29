<?php

namespace Tests\Feature\Pricing;

use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Models\User;
use Database\Seeders\LocalPosIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductPriceQuoteTest extends TestCase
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

    public function test_quote_selects_the_highest_quantity_tier_that_applies(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $product = EloquentProduct::where('sku', 'ENVAX-LOCAL-VASO-7OZ')->firstOrFail();
        DB::table('product_price_tiers')->where('product_id', $product->id)->where('minimum_quantity', 1)->update(['unit_price' => 250]);
        foreach ([[50, 220], [200, 195], [1000, 180]] as [$minimum, $price]) {
            DB::table('product_price_tiers')->insert([
                'organization_id' => $product->organization_id, 'site_id' => $product->site_id,
                'product_id' => $product->id, 'minimum_quantity' => $minimum, 'unit_price' => $price,
                'currency' => 'COP', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=49&currency=COP')
            ->assertOk()->assertJson(['unit_price' => 250, 'line_total' => 12250, 'minimum_quantity' => 1]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=50&currency=COP')
            ->assertOk()->assertJson(['unit_price' => 220, 'line_total' => 11000, 'minimum_quantity' => 50]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=199&currency=COP')
            ->assertOk()->assertJson(['unit_price' => 220, 'line_total' => 43780, 'minimum_quantity' => 50]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=200&currency=COP')
            ->assertOk()->assertJson(['success' => true, 'quantity' => 200, 'unit_price' => 195, 'line_total' => 39000, 'minimum_quantity' => 200]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=999&currency=COP')
            ->assertOk()->assertJson(['unit_price' => 195, 'line_total' => 194805, 'minimum_quantity' => 200]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=1000&currency=COP')
            ->assertOk()->assertJson(['unit_price' => 180, 'minimum_quantity' => 1000]);
    }

    public function test_quote_breaks_down_included_and_excluded_product_tax(): void
    {
        $operator = User::where('email', 'pos-integration@envax.local')->firstOrFail();
        $product = EloquentProduct::where('sku', 'ENVAX-LOCAL-VASO-7OZ')->firstOrFail();
        $scope = ['organization_id' => $product->organization_id, 'site_id' => $product->site_id, 'product_id' => $product->id];

        DB::table('product_tax_rules')->insert($scope + [
            'tax_code' => 'VAT-TEST', 'tax_rate_percent' => 19, 'tax_included' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=2&currency=COP')
            ->assertOk()->assertJson([
                'tax_code' => 'VAT-TEST', 'tax_rate_percent' => 19, 'tax_included' => true,
                'taxable_amount' => 7563.0252, 'tax_amount' => 1436.9748, 'total_amount' => 9000,
            ]);

        DB::table('product_tax_rules')->where($scope)->update(['tax_included' => false]);
        $this->actingAs($operator)->getJson('/api/v1/pricing/products/ENVAX-LOCAL-VASO-7OZ/quote?quantity=2&currency=COP')
            ->assertOk()->assertJson([
                'tax_included' => false, 'taxable_amount' => 9000, 'tax_amount' => 1710, 'total_amount' => 10710,
            ]);
    }
}
