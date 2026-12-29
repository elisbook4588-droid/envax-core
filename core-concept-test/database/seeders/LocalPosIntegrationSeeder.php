<?php

namespace Database\Seeders;

use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Domains\Core\Infrastructure\EloquentPermission;
use App\Domains\Core\Infrastructure\EloquentRole;
use App\Domains\Core\Infrastructure\EloquentSite;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockBalance;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Synthetic, local-only records for the RC050 ↔ Core integration slice. */
class LocalPosIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        if ((string) config('app.env') !== 'local') {
            throw new RuntimeException('POS integration fixtures are restricted to the local environment.');
        }

        $password = (string) env('ENVAX_LOCAL_POS_PASSWORD', '');
        if (strlen($password) < 16) {
            throw new RuntimeException('Set ENVAX_LOCAL_POS_PASSWORD (at least 16 characters) in the ignored local .env.');
        }

        DB::transaction(function () use ($password): void {
            $organization = EloquentOrganization::firstOrCreate(
                ['slug' => 'envax-pos-local-integration'],
                ['name' => 'ENVAX POS Local (FICTICIO)', 'currency' => 'COP', 'timezone' => 'America/Bogota'],
            );
            $site = EloquentSite::firstOrCreate(
                ['organization_id' => $organization->id, 'slug' => 'envax-pos-local-site'],
                ['name' => 'Sucursal local de prueba (FICTICIA)', 'timezone' => 'America/Bogota', 'is_active' => true],
            );
            $team = Team::firstOrCreate(
                ['slug' => 'envax-pos-local-integration'],
                ['name' => 'ENVAX POS Local (FICTICIO)', 'is_personal' => false],
            );

            $permissionRows = [
                ['name' => 'Crear pedidos de prueba', 'slug' => 'orders.create', 'action' => 'create', 'module' => 'orders'],
                ['name' => 'Registrar ventas locales de prueba', 'slug' => 'sales.create', 'action' => 'create', 'module' => 'sales'],
                ['name' => 'Consultar comprobantes locales de prueba', 'slug' => 'sales.view', 'action' => 'view', 'module' => 'sales'],
                ['name' => 'Abrir caja local de prueba', 'slug' => 'cash.sessions.create', 'action' => 'create', 'module' => 'cash'],
                ['name' => 'Consultar caja local de prueba', 'slug' => 'cash.sessions.view', 'action' => 'view', 'module' => 'cash'],
                ['name' => 'Registrar relevo local de prueba', 'slug' => 'cash.sessions.handoff', 'action' => 'handoff', 'module' => 'cash'],
                ['name' => 'Registrar movimiento local de prueba', 'slug' => 'cash.movements.create', 'action' => 'create', 'module' => 'cash'],
                ['name' => 'Registrar arqueo local de prueba', 'slug' => 'cash.counts.create', 'action' => 'create', 'module' => 'cash'],
                ['name' => 'Aprobar diferencia local de prueba', 'slug' => 'cash.counts.approve', 'action' => 'approve', 'module' => 'cash'],
                ['name' => 'Solicitar gasto local de prueba', 'slug' => 'cash.expenses.create', 'action' => 'create', 'module' => 'cash'],
                ['name' => 'Aprobar gasto local de prueba', 'slug' => 'cash.expenses.approve', 'action' => 'approve', 'module' => 'cash'],
                ['name' => 'Consultar precios locales de prueba', 'slug' => 'pricing.quote', 'action' => 'quote', 'module' => 'pricing'],
                ['name' => 'Administrar ficha comercial local de prueba', 'slug' => 'catalog.products.manage', 'action' => 'manage', 'module' => 'catalog'],
            ];
            $permissionIds = collect($permissionRows)->mapWithKeys(fn (array $row): array => [$row['slug'] => (int) EloquentPermission::firstOrCreate(
                ['slug' => $row['slug']],
                $row,
            )->id])->all();
            $role = EloquentRole::firstOrCreate(
                ['organization_id' => $organization->id, 'slug' => 'envax-pos-local-integration'],
                ['name' => 'POS Local Integration (FICTICIO)'],
            );
            $role->permissions()->syncWithoutDetaching(array_values(array_intersect_key($permissionIds, array_flip([
                'orders.create', 'sales.create', 'sales.view', 'cash.sessions.create', 'cash.sessions.view', 'cash.sessions.handoff',
                'cash.movements.create', 'cash.counts.create', 'cash.expenses.create', 'pricing.quote', 'catalog.products.manage',
            ]))));
            $supervisorRole = EloquentRole::firstOrCreate(
                ['organization_id' => $organization->id, 'slug' => 'envax-cash-supervisor-local'],
                ['name' => 'Supervisor Caja Local (FICTICIO)'],
            );
            $supervisorRole->permissions()->syncWithoutDetaching(array_values(array_intersect_key($permissionIds, array_flip([
                'cash.sessions.view', 'cash.sessions.handoff', 'cash.movements.create', 'cash.counts.create',
                'cash.counts.approve', 'cash.expenses.approve',
            ]))));

            $operator = User::firstOrCreate(
                ['email' => 'pos-integration@envax.local'],
                [
                    'name' => 'POS Integration Local (FICTICIO)',
                    'password' => Hash::make($password),
                    'organization_id' => $organization->id,
                    'current_site_id' => $site->id,
                ],
            );
            $operator->forceFill([
                'organization_id' => $organization->id,
                'current_site_id' => $site->id,
                'current_team_id' => $team->id,
                'email_verified_at' => $operator->email_verified_at ?? now(),
            ])->save();
            $operator->roles()->syncWithoutDetaching([$role->id]);
            $operator->teams()->syncWithoutDetaching([$team->id => ['role' => TeamRole::Owner->value]]);

            DB::table('organization_user')->insertOrIgnore([
                'organization_id' => $organization->id, 'user_id' => $operator->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('site_user')->insertOrIgnore([
                'site_id' => $site->id, 'user_id' => $operator->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $supervisor = User::firstOrCreate(
                ['email' => 'caja-supervisor@envax.local'],
                [
                    'name' => 'Supervisor Caja Local (FICTICIO)',
                    'password' => Hash::make($password),
                    'organization_id' => $organization->id,
                    'current_site_id' => $site->id,
                ],
            );
            $supervisor->forceFill([
                'organization_id' => $organization->id,
                'current_site_id' => $site->id,
                'current_team_id' => $team->id,
                'email_verified_at' => $supervisor->email_verified_at ?? now(),
            ])->save();
            $supervisor->roles()->syncWithoutDetaching([$supervisorRole->id]);
            $supervisor->teams()->syncWithoutDetaching([$team->id => ['role' => TeamRole::Owner->value]]);
            DB::table('organization_user')->insertOrIgnore([
                'organization_id' => $organization->id, 'user_id' => $supervisor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('site_user')->insertOrIgnore([
                'site_id' => $site->id, 'user_id' => $supervisor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $customer = DB::table('customers')->where('customer_number', 'ENVAX-LOCAL-001')->first();
            if (! $customer) {
                DB::table('customers')->insert([
                    'organization_id' => $organization->id, 'customer_number' => 'ENVAX-LOCAL-001',
                    'name' => 'Cliente de integración (FICTICIO)', 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $product = EloquentProduct::firstOrCreate(
                ['organization_id' => $organization->id, 'site_id' => $site->id, 'sku' => 'ENVAX-LOCAL-VASO-7OZ'],
                ['name' => 'Vaso 7 oz de integración (FICTICIO)', 'external_trade_item_id' => 'ENVAX-LOCAL-GTIN-001', 'uom' => 'UN', 'is_active' => true],
            );
            EloquentStockBalance::firstOrCreate(
                ['organization_id' => $organization->id, 'site_id' => $site->id, 'product_id' => $product->id, 'location' => 'DEFAULT', 'lot_serial' => null],
                ['quantity_on_hand' => 25, 'quantity_reserved' => 0, 'quantity_available' => 25, 'quantity_blocked' => 0, 'quantity_in_quarantine' => 0],
            );
            DB::table('product_price_tiers')->insertOrIgnore([
                'organization_id' => $organization->id, 'site_id' => $site->id, 'product_id' => $product->id,
                'minimum_quantity' => 1, 'unit_price' => 4500, 'currency' => 'COP', 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }
}
