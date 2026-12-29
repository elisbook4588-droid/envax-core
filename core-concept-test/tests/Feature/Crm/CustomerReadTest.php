<?php

namespace Tests\Feature\Crm;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_se_consulta_por_numero_dentro_de_la_organizacion_del_usuario(): void
    {
        [$user, $organization] = $this->userWithContext('crm-org', 'CRM Sede');
        DB::table('customers')->insert(['organization_id' => $organization->id, 'customer_number' => 'CUS-100', 'name' => 'Cliente API', 'email' => 'cliente@example.test', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->getJson(route('api.crm.customers.show', ['customerNumber' => 'CUS-100']), ['X-Correlation-Id' => 'crm-test-correlation'])
            ->assertOk()->assertHeader('X-Correlation-Id', 'crm-test-correlation')
            ->assertJsonPath('customer.customer_number', 'CUS-100')->assertJsonPath('customer.name', 'Cliente API');
    }

    public function test_cliente_de_otra_organizacion_no_se_expone(): void
    {
        [$user] = $this->userWithContext('crm-org-b', 'CRM Sede B');
        $other = EloquentOrganization::create(['name' => 'Otra', 'slug' => 'otra-crm', 'currency' => 'USD', 'timezone' => 'America/Bogota']);
        DB::table('customers')->insert(['organization_id' => $other->id, 'customer_number' => 'CUS-999', 'name' => 'Privado', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->getJson(route('api.crm.customers.show', ['customerNumber' => 'CUS-999']))->assertNotFound();
    }

    private function userWithContext(string $slug, string $siteName): array
    {
        $organization = EloquentOrganization::create(['name' => $slug, 'slug' => $slug, 'currency' => 'USD', 'timezone' => 'America/Bogota']);
        $site = EloquentSite::create(['organization_id' => $organization->id, 'name' => $siteName, 'slug' => $slug.'-site', 'timezone' => 'America/Bogota', 'is_active' => true]);
        $user = User::factory()->create(['organization_id' => $organization->id, 'current_site_id' => $site->id]);
        DB::table('organization_user')->insert(['organization_id' => $organization->id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('site_user')->insert(['site_id' => $site->id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        return [$user, $organization];
    }
}
