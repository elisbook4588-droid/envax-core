<?php

namespace Tests\Feature\Warehouse;

use App\Domains\Warehouse\Infrastructure\EloquentCycleCount;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class RegisterCycleCountTest extends TestCase
{
    use RefreshDatabase;

    private EloquentOrganization $organization;

    private EloquentSite $site;

    private EloquentProduct $product;

    private EloquentStockBalance $stockBalance;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = EloquentOrganization::create([
            'name' => 'Organización de prueba',
            'slug' => 'org-prueba',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $this->site = EloquentSite::create([
            'organization_id' => $this->organization->id,
            'name' => 'Sede principal',
            'slug' => 'principal',
            'timezone' => 'America/Bogota',
        ]);

        $permission = EloquentPermission::create([
            'name' => 'Registrar conteos',
            'slug' => 'warehouse.counts.create',
            'module' => 'warehouse',
            'action' => 'create',
        ]);
        $viewPermission = EloquentPermission::create([
            'name' => 'Consultar conteos',
            'slug' => 'warehouse.counts.view',
            'module' => 'warehouse',
            'action' => 'view',
        ]);

        $role = EloquentRole::create([
            'organization_id' => $this->organization->id,
            'name' => 'Operador Warehouse',
            'slug' => 'warehouse-operator',
        ]);
        $role->permissions()->attach([$permission->id, $viewPermission->id]);

        $this->operator = User::factory()->create([
            'organization_id' => $this->organization->id,
            'current_site_id' => $this->site->id,
        ]);
        $this->operator->roles()->attach($role);
        DB::table('organization_user')->insert([
            'organization_id' => $this->organization->id,
            'user_id' => $this->operator->id,
            'is_owner' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('site_user')->insert([
            'site_id' => $this->site->id,
            'user_id' => $this->operator->id,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->product = EloquentProduct::create([
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'sku' => 'PROD-001',
            'name' => 'Producto de prueba',
            'uom' => 'UN',
            'is_active' => true,
        ]);

        // Saldo previo en sistema
        $this->stockBalance = EloquentStockBalance::create([
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'product_id' => $this->product->id,
            'location' => 'A-01',
            'quantity_on_hand' => 100,
            'quantity_reserved' => 0,
            'quantity_blocked' => 0,
            'quantity_in_quarantine' => 0,
        ]);
    }

    public function test_conteo_registra_diferencia_sin_tocar_stock_balances(): void
    {
        $saldoAntes = EloquentStockBalance::where('organization_id', $this->organization->id)
            ->where('site_id', $this->site->id)
            ->where('product_id', $this->product->id)
            ->where('location', 'A-01')
            ->value('quantity_on_hand');

        $this->assertEquals(100.0, (float) $saldoAntes);

        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'device-001',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'location' => 'A-01',
                    'system_quantity' => 100,
                    'counted_quantity' => 95,
                    'evidence' => 'conteo-fisico-001.jpg',
                ],
            ],
        ], ['Idempotency-Key' => 'count-001']);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);

        // El conteo se registró en estado pending_review
        $this->assertDatabaseHas('cycle_counts', [
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'status' => 'pending_review',
        ]);

        // La línea de conteo registra la diferencia (evidencia)
        $this->assertDatabaseHas('cycle_count_lines', [
            'cycle_count_id' => EloquentCycleCount::first()->id,
            'product_id' => $this->product->id,
            'location' => 'A-01',
            'system_quantity' => 100,
            'counted_quantity' => 95,
            'difference' => -5,
        ]);

        // REGLA C-06: el stock_balances NO debe haberse tocado por el conteo
        $saldoDespues = EloquentStockBalance::where('organization_id', $this->organization->id)
            ->where('site_id', $this->site->id)
            ->where('product_id', $this->product->id)
            ->where('location', 'A-01')
            ->value('quantity_on_hand');

        $this->assertEquals(100.0, (float) $saldoDespues, 'El conteo cíclico no debe ajustar el saldo automáticamente.');
    }

    public function test_conteo_sin_lineas_devuelve_422(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'device-001',
            'lines' => [],
        ], ['Idempotency-Key' => 'count-empty']);

        $response->assertStatus(422);
    }

    public function test_usuario_no_autenticado_es_rechazado(): void
    {
        $response = $this->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'device-unauthenticated',
            'lines' => [[
                'product_id' => $this->product->id,
                'location' => 'A-01',
                'counted_quantity' => 95,
            ]],
        ], ['Idempotency-Key' => 'count-unauthenticated']);

        $response->assertUnauthorized();
    }

    public function test_reintento_idempotente_devuelve_el_mismo_resultado_sin_duplicar(): void
    {
        $payload = [
            'device_id' => 'device-001',
            'lines' => [[
                'product_id' => $this->product->id,
                'location' => 'A-01',
                'counted_quantity' => 95,
            ]],
        ];

        $first = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            $payload,
            ['Idempotency-Key' => 'count-idempotent'],
        );
        $second = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            $payload,
            ['Idempotency-Key' => 'count-idempotent'],
        );

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json(), $second->json());
        $this->assertDatabaseCount('cycle_counts', 1);
        $this->assertDatabaseCount('cycle_count_lines', 1);
    }

    public function test_reintento_con_misma_clave_y_payload_distinto_devuelve_conflicto(): void
    {
        $headers = ['Idempotency-Key' => 'count-conflict'];
        $basePayload = [
            'device_id' => 'device-001',
            'lines' => [[
                'product_id' => $this->product->id,
                'location' => 'A-01',
                'counted_quantity' => 95,
            ]],
        ];

        $first = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            $basePayload,
            $headers,
        );
        $second = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            [
                ...$basePayload,
                'lines' => [[
                    'product_id' => $this->product->id,
                    'location' => 'A-01',
                    'counted_quantity' => 96,
                ]],
            ],
            $headers,
        );

        $first->assertCreated();
        $second->assertStatus(409)->assertJsonPath('error', 'idempotency_conflict');
        $this->assertDatabaseCount('cycle_counts', 1);
        $this->assertDatabaseCount('cycle_count_lines', 1);
    }

    public function test_datos_historicos_con_idempotencia_nula_no_colisionan(): void
    {
        EloquentCycleCount::create([
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'status' => 'approved',
            'created_by' => $this->operator->id,
            'device_id' => null,
            'idempotency_key' => null,
        ]);
        EloquentCycleCount::create([
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'status' => 'approved',
            'created_by' => $this->operator->id,
            'device_id' => null,
            'idempotency_key' => null,
        ]);

        $this->assertDatabaseCount('cycle_counts', 2);
    }

    public function test_fk_impide_linea_huerfana_y_borra_lineas_al_borrar_conteo(): void
    {
        $count = EloquentCycleCount::create([
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'status' => 'pending_review',
            'created_by' => $this->operator->id,
            'device_id' => 'device-fk',
            'idempotency_key' => 'count-fk',
        ]);

        DB::table('cycle_count_lines')->insert([
            'organization_id' => $this->organization->id,
            'site_id' => $this->site->id,
            'cycle_count_id' => $count->id,
            'product_id' => $this->product->id,
            'location' => 'A-01',
            'system_quantity' => 100,
            'counted_quantity' => 95,
            'difference' => -5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertThrows(function (): void {
            DB::transaction(function (): void {
                DB::table('cycle_count_lines')->insert([
                'organization_id' => $this->organization->id,
                'site_id' => $this->site->id,
                'cycle_count_id' => 999999,
                'product_id' => $this->product->id,
                'location' => 'A-02',
                'system_quantity' => 100,
                'counted_quantity' => 95,
                'difference' => -5,
                'created_at' => now(),
                'updated_at' => now(),
                ]);
            });
        }, QueryException::class);

        $count->delete();
        $this->assertDatabaseMissing('cycle_count_lines', ['cycle_count_id' => $count->id]);
    }

    public function test_falla_de_una_linea_revierte_el_encabezado_y_las_lineas(): void
    {
        $response = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            [
                'device_id' => 'device-atomic',
                'lines' => [
                    [
                        'product_id' => $this->product->id,
                        'location' => 'A-01',
                        'counted_quantity' => 95,
                    ],
                    [
                        'product_id' => 999,
                        'location' => 'A-01',
                        'counted_quantity' => 5,
                    ],
                ],
            ],
            ['Idempotency-Key' => 'count-atomic'],
        );

        $response->assertStatus(422)->assertJsonPath('error', 'product_not_found');
        $this->assertDatabaseCount('cycle_counts', 0);
        $this->assertDatabaseCount('cycle_count_lines', 0);
    }

    public function test_sede_fuera_del_contexto_del_usuario_es_rechazada(): void
    {
        $response = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            [
                'site_id' => 2,
                'device_id' => 'device-wrong-site',
                'lines' => [[
                    'product_id' => $this->product->id,
                    'location' => 'A-01',
                    'counted_quantity' => 95,
                ]],
            ],
            ['Idempotency-Key' => 'count-wrong-site'],
        );

        $response->assertForbidden();
    }

    public function test_cantidad_esperada_y_diferencia_se_calculan_desde_el_saldo_servidor(): void
    {
        $response = $this->actingAs($this->operator)->postJson(
            route('api.warehouse.counts.store'),
            [
                'device_id' => 'device-server-snapshot',
                'lines' => [[
                    'product_id' => $this->product->id,
                    'location' => 'A-01',
                    'system_quantity' => 9999,
                    'counted_quantity' => 95,
                ]],
            ],
            ['Idempotency-Key' => 'count-server-snapshot'],
        );

        $response->assertCreated();
        $this->assertDatabaseHas('cycle_count_lines', [
            'system_quantity' => 100,
            'difference' => -5,
        ]);
    }

    public function test_listar_conteos_pendientes(): void
    {
        $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'device-pending',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'location' => 'A-01',
                    'counted_quantity' => 10,
                ],
            ],
        ], ['Idempotency-Key' => 'count-pending']);

        $response = $this->actingAs($this->operator)->getJson(route('api.warehouse.counts.pending'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'counts']);
        $this->assertCount(1, $response->json('counts'));
    }

    public function test_listar_pendientes_devuelve_resumen_seguro_de_lineas_y_no_expone_contexto(): void
    {
        $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'device-pending-summary',
            'lines' => [[
                'product_id' => $this->product->id,
                'location' => 'A-01',
                'counted_quantity' => 95,
            ]],
        ], ['Idempotency-Key' => 'count-pending-summary'])->assertCreated();

        $response = $this->actingAs($this->operator)->getJson(route('api.warehouse.counts.pending'));

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'counts' => [[
                    'id', 'status', 'created_at',
                    'lines' => [[
                        'product_id', 'sku', 'name', 'uom', 'location',
                        'expected', 'system_quantity', 'observed', 'counted_quantity', 'difference',
                    ]],
                ]],
            ])
            ->assertJsonPath('counts.0.id', fn ($id) => is_int($id))
            ->assertJsonPath('counts.0.lines.0.product_id', $this->product->id)
            ->assertJsonPath('counts.0.lines.0.sku', 'PROD-001')
            ->assertJsonPath('counts.0.lines.0.name', 'Producto de prueba')
            ->assertJsonPath('counts.0.lines.0.uom', 'UN')
            ->assertJsonPath('counts.0.lines.0.location', 'A-01')
            ->assertJsonPath('counts.0.lines.0.expected', 100)
            ->assertJsonPath('counts.0.lines.0.system_quantity', 100)
            ->assertJsonPath('counts.0.lines.0.observed', 95)
            ->assertJsonPath('counts.0.lines.0.counted_quantity', 95)
            ->assertJsonPath('counts.0.lines.0.difference', -5);

        $this->assertArrayNotHasKey('organization_id', $response->json('counts.0'));
        $this->assertArrayNotHasKey('site_id', $response->json('counts.0'));
        $this->assertArrayNotHasKey('created_by', $response->json('counts.0'));
    }

    public function test_listar_pendientes_no_filtra_por_contexto_enviado_ni_expone_otra_organizacion(): void
    {
        $this->actingAs($this->operator)->postJson(route('api.warehouse.counts.store'), [
            'device_id' => 'device-own-context',
            'lines' => [[
                'product_id' => $this->product->id,
                'location' => 'A-01',
                'counted_quantity' => 99,
            ]],
        ], ['Idempotency-Key' => 'count-own-context'])->assertCreated();

        $otherOrganization = EloquentOrganization::create([
            'name' => 'Otra organización', 'slug' => 'otra-organizacion', 'currency' => 'USD', 'timezone' => 'America/Bogota',
        ]);
        $otherSite = EloquentSite::create([
            'organization_id' => $otherOrganization->id, 'name' => 'Otra sede', 'slug' => 'otra-sede', 'timezone' => 'America/Bogota',
        ]);
        $otherProduct = EloquentProduct::create([
            'organization_id' => $otherOrganization->id, 'site_id' => $otherSite->id,
            'sku' => 'OTHER-001', 'name' => 'Producto ajeno', 'uom' => 'UN', 'is_active' => true,
        ]);
        EloquentStockBalance::create([
            'organization_id' => $otherOrganization->id, 'site_id' => $otherSite->id,
            'product_id' => $otherProduct->id, 'location' => 'Z-99', 'quantity_on_hand' => 50,
            'quantity_reserved' => 0, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0,
        ]);
        $otherCount = EloquentCycleCount::create([
            'organization_id' => $otherOrganization->id, 'site_id' => $otherSite->id,
            'status' => 'pending_review', 'created_by' => $this->operator->id,
            'device_id' => 'other-device', 'idempotency_key' => 'other-count',
        ]);
        DB::table('cycle_count_lines')->insert([
            'organization_id' => $otherOrganization->id, 'site_id' => $otherSite->id,
            'cycle_count_id' => $otherCount->id, 'product_id' => $otherProduct->id,
            'location' => 'Z-99', 'system_quantity' => 50, 'counted_quantity' => 49,
            'difference' => -1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $scopedResponse = $this->actingAs($this->operator)->getJson(route('api.warehouse.counts.pending'));
        $scopedResponse->assertOk();
        $this->assertCount(1, $scopedResponse->json('counts'));
        $this->assertSame('PROD-001', $scopedResponse->json('counts.0.lines.0.sku'));

        $response = $this->actingAs($this->operator)->getJson(route('api.warehouse.counts.pending', [
            'organization_id' => $otherOrganization->id,
            'site_id' => $otherSite->id,
        ]));

        $response->assertStatus(422);
    }

    public function test_listar_pendientes_requiere_permiso_de_lectura(): void
    {
        $this->operator->roles()->first()->permissions()->detach(EloquentPermission::where('slug', 'warehouse.counts.view')->value('id'));

        $this->actingAs($this->operator)
            ->getJson(route('api.warehouse.counts.pending'))
            ->assertForbidden();
    }
}
