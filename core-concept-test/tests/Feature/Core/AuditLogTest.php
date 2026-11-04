<?php

namespace Tests\Feature\Core;

use App\Domains\Core\Application\AuditLogger;
use App\Domains\Core\Infrastructure\EloquentAuditLog;
use App\Domains\Core\Infrastructure\EloquentOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logger_registra_evento_con_actor_organizacion_accion_y_timestamp(): void
    {
        $organization = EloquentOrganization::create([
            'name' => 'Organización Test',
            'slug' => 'org-test',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $user = User::factory()->create([
            'name' => 'Usuario auditor',
            'email' => 'auditor@example.com',
            'organization_id' => $organization->id,
        ]);

        $auditId = app(AuditLogger::class)->log(
            action: 'login',
            context: [
                'user' => $user,
                'organization_id' => $user->organization_id,
                'subject_type' => 'App\Models\User',
                'subject_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test-agent',
                'correlation_id' => 'test-correlation-123',
            ],
            oldValues: [],
            newValues: [],
        );

        $this->assertIsInt($auditId);
        $this->assertGreaterThan(0, $auditId);

        $record = EloquentAuditLog::find($auditId);

        $this->assertNotNull($record);
        $this->assertEquals('login', $record->action);
        $this->assertEquals($user->id, $record->user_id);
        $this->assertEquals($user->organization_id, $record->organization_id);
        $this->assertEquals('App\Models\User', $record->subject_type);
        $this->assertEquals($user->id, $record->subject_id);
        $this->assertEquals('127.0.0.1', $record->ip_address);
        $this->assertEquals('test-agent', $record->user_agent);
        $this->assertEquals('test-correlation-123', $record->correlation_id);
        $this->assertNotNull($record->created_at);
    }

    public function test_audit_logger_registra_creacion_de_pedido(): void
    {
        $organization = EloquentOrganization::create([
            'name' => 'Organización Test',
            'slug' => 'org-test',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $user = User::factory()->create([
            'name' => 'Usuario ventas',
            'email' => 'ventas@example.com',
            'organization_id' => $organization->id,
        ]);

        $auditId = app(AuditLogger::class)->log(
            action: 'order.created',
            context: [
                'user' => $user,
                'organization_id' => $user->organization_id,
                'subject_type' => 'App\Domains\Orders\Infrastructure\EloquentOrder',
                'subject_id' => 42,
                'subject_reference' => 'ORD-00042',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test-agent',
                'correlation_id' => 'order-created-42',
            ],
            oldValues: [],
            newValues: ['total_amount' => 150.00, 'currency' => 'USD', 'customer_id' => 7],
        );

        $record = EloquentAuditLog::find($auditId);

        $this->assertNotNull($record);
        $this->assertEquals('order.created', $record->action);
        $this->assertStringContainsString('total_amount', $record->new_values);
        $this->assertStringContainsString('150', $record->new_values);
        $this->assertNull($record->old_values);
    }

    public function test_audit_logger_registra_apertura_de_caja(): void
    {
        $organization = EloquentOrganization::create([
            'name' => 'Organización Test',
            'slug' => 'org-test',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $user = User::factory()->create([
            'name' => 'Cajero',
            'email' => 'cajero@example.com',
            'organization_id' => $organization->id,
        ]);

        $auditId = app(AuditLogger::class)->log(
            action: 'cash.session.opened',
            context: [
                'user' => $user,
                'organization_id' => $user->organization_id,
                'subject_type' => 'App\Domains\Cashier\Infrastructure\EloquentCashSession',
                'subject_id' => 9,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'pos-terminal-1',
                'correlation_id' => 'cash-open-9',
            ],
            oldValues: [],
            newValues: ['opening_amount' => 100.00, 'currency' => 'USD'],
        );

        $record = EloquentAuditLog::find($auditId);

        $this->assertNotNull($record);
        $this->assertEquals('cash.session.opened', $record->action);
        $this->assertStringContainsString('opening_amount', $record->new_values);
    }

    public function test_audit_logger_no_guarda_contraseñas_ni_secretos(): void
    {
        $organization = EloquentOrganization::create([
            'name' => 'Organización Test',
            'slug' => 'org-test',
            'currency' => 'USD',
            'timezone' => 'America/Bogota',
        ]);

        $user = User::factory()->create([
            'name' => 'Usuario',
            'email' => 'secret@example.com',
            'organization_id' => $organization->id,
        ]);

        $auditId = app(AuditLogger::class)->log(
            action: 'user.updated',
            context: [
                'user' => $user,
                'organization_id' => $user->organization_id,
                'subject_type' => 'App\Models\User',
                'subject_id' => $user->id,
            ],
            oldValues: ['password' => 'should-not-be-stored', 'email' => 'old@example.com'],
            newValues: ['password' => 'also-should-not-be-stored', 'email' => 'new@example.com'],
        );

        $record = EloquentAuditLog::find($auditId);

        $oldValues = json_decode($record->old_values, true);
        $newValues = json_decode($record->new_values, true);

        $this->assertArrayNotHasKey('password', $oldValues);
        $this->assertArrayNotHasKey('password', $newValues);
        $this->assertEquals('old@example.com', $oldValues['email']);
        $this->assertEquals('new@example.com', $newValues['email']);
    }
}
