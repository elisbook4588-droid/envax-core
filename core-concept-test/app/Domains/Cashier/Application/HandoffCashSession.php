<?php

namespace App\Domains\Cashier\Application;

use App\Domains\Cashier\Infrastructure\EloquentCashHandoff;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Domains\Core\Application\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HandoffCashSession
{
    public function __construct(private AuditLogger $auditLogger, private CashDenominations $cashDenominations) {}

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function execute(array $input): array
    {
        $denominations = $this->cashDenominations->normalize($input['denominations'], (string) ($input['currency'] ?? 'COP'));
        $declared = $this->cashDenominations->total($denominations);
        $fingerprint = hash('sha256', json_encode([
            'session_id' => (int) $input['session_id'], 'from_user_id' => (int) $input['user_id'],
            'to_user_id' => (int) $input['to_user_id'], 'denominations' => $denominations,
            'note' => $input['note'] ?? null,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($input, $denominations, $declared, $fingerprint): array {
            $existing = EloquentCashHandoff::query()->where('organization_id', $input['organization_id'])
                ->where('site_id', $input['site_id'])->where('idempotency_key', $input['idempotency_key'])->first();
            if ($existing) {
                if (! hash_equals((string) $existing->idempotency_fingerprint, $fingerprint)) {
                    throw new CashOperationException('idempotency_conflict', 'La clave ya fue usada con otro relevo.');
                }

                return $this->response($existing) + ['replayed' => true];
            }

            $session = EloquentCashSession::query()->whereKey($input['session_id'])
                ->where('organization_id', $input['organization_id'])->where('site_id', $input['site_id'])
                ->lockForUpdate()->first();
            if (! $session) {
                throw new CashOperationException('cash_session_not_found', 'La sesión no existe en la sede actual.');
            }
            if ($session->status !== 'open') {
                throw new CashOperationException('cash_session_not_open', 'La sesión no está abierta.');
            }
            if ((int) $session->user_id !== (int) $input['user_id']) {
                throw new CashOperationException('cash_handoff_not_owner', 'Solo el cajero responsable puede entregar la sesión.');
            }
            if ((int) $input['to_user_id'] === (int) $input['user_id']) {
                throw new CashOperationException('cash_handoff_same_user', 'El relevo debe asignarse a otro cajero.');
            }

            $recipientIsMember = DB::table('users')
                ->join('organization_user', 'organization_user.user_id', '=', 'users.id')
                ->join('site_user', 'site_user.user_id', '=', 'users.id')
                ->where('users.id', $input['to_user_id'])
                ->where('organization_user.organization_id', $input['organization_id'])
                ->where('site_user.site_id', $input['site_id'])->exists();
            if (! $recipientIsMember) {
                throw new CashOperationException('cash_handoff_recipient_not_found', 'El cajero receptor no pertenece a la organización y sede.');
            }
            $recipient = User::query()->find($input['to_user_id']);
            if (! $recipient?->hasPermission('cash.sessions.view') || ! $recipient->hasPermission('cash.movements.create')) {
                throw new CashOperationException('cash_handoff_recipient_not_authorized', 'El cajero receptor no tiene permisos para operar Caja.');
            }

            $expected = (float) $session->expected_amount;
            $difference = round($declared - $expected, 4);
            if (abs($difference) > 0.0001 && ! ($input['can_approve_difference'] ?? false)) {
                throw new CashOperationException('cash_handoff_difference_permission', 'Una diferencia de caja requiere autorización de supervisor.');
            }
            $handoff = EloquentCashHandoff::create([
                'organization_id' => $input['organization_id'], 'site_id' => $input['site_id'],
                'cash_session_id' => $session->id, 'from_user_id' => $input['user_id'], 'to_user_id' => $input['to_user_id'],
                'expected_amount' => $expected, 'declared_amount' => $declared, 'difference' => $difference,
                'denominations' => $denominations, 'note' => $input['note'] ?? null,
                'status' => abs($difference) <= 0.0001 ? 'accepted' : 'approved',
                'idempotency_key' => $input['idempotency_key'], 'idempotency_fingerprint' => $fingerprint,
            ]);
            $session->user_id = $input['to_user_id'];
            $session->save();
            $this->auditLogger->log('cash.session.handed_off', [
                'organization_id' => $session->organization_id, 'user_id' => $input['user_id'],
                'subject_type' => 'cash_session', 'subject_id' => $session->id,
            ], ['user_id' => (int) $input['user_id']], [
                'user_id' => (int) $input['to_user_id'], 'handoff_id' => (int) $handoff->id,
                'declared_amount' => $declared, 'difference' => $difference, 'status' => $handoff->status,
            ]);

            return $this->response($handoff) + ['replayed' => false];
        });
    }

    /** @return array<string,mixed> */
    private function response(EloquentCashHandoff $handoff): array
    {
        return [
            'handoff_id' => (int) $handoff->id,
            'session_id' => (int) $handoff->cash_session_id,
            'from_user_id' => (int) $handoff->from_user_id,
            'to_user_id' => (int) $handoff->to_user_id,
            'expected_amount' => (float) $handoff->expected_amount,
            'declared_amount' => (float) $handoff->declared_amount,
            'difference' => (float) $handoff->difference,
            'status' => $handoff->status,
        ];
    }
}
