<?php

namespace App\Http\Controllers\Cash;

use App\Domains\Cashier\Application\ApproveCashCount;
use App\Domains\Cashier\Application\CashOperationException;
use App\Domains\Cashier\Application\HandoffCashSession;
use App\Domains\Cashier\Application\OpenCashSession;
use App\Domains\Cashier\Application\RegisterCashCount;
use App\Domains\Cashier\Application\RegisterCashMovement;
use App\Domains\Cashier\Application\ReverseCashMovement;
use App\Domains\Cashier\Infrastructure\EloquentCashCount;
use App\Domains\Cashier\Infrastructure\EloquentCashExpense;
use App\Domains\Cashier\Infrastructure\EloquentCashSession;
use App\Http\Controllers\Cash\Concerns\AuthorizesCashContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashSessionController extends Controller
{
    use AuthorizesCashContext;

    public function index(Request $request): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.sessions.view');
        $context = $this->cashContext($request);
        $limit = min(max((int) $request->query('limit', 30), 1), 100);
        $sessions = DB::table('cash_sessions as session')
            ->leftJoin('users', 'users.id', '=', 'session.user_id')
            ->where('session.organization_id', $context['organization_id'])
            ->where('session.site_id', $context['site_id'])
            ->orderByDesc('session.id')->limit($limit)
            ->get(['session.id', 'session.status', 'session.user_id', 'users.name as user_name', 'session.opening_amount', 'session.expected_amount', 'session.declared_amount', 'session.difference', 'session.currency', 'session.opened_at', 'session.closed_at'])
            ->map(fn (object $session): array => [
                'session_id' => (int) $session->id,
                'status' => $session->status,
                'user_id' => (int) $session->user_id,
                'user_name' => $session->user_name,
                'opening_amount' => (float) $session->opening_amount,
                'expected_amount' => (float) $session->expected_amount,
                'declared_amount' => $session->declared_amount === null ? null : (float) $session->declared_amount,
                'difference' => $session->difference === null ? null : (float) $session->difference,
                'currency' => strtoupper((string) $session->currency),
                'opened_at' => $session->opened_at,
                'closed_at' => $session->closed_at,
            ]);

        return response()->json(['success' => true, 'sessions' => $sessions]);
    }

    public function current(Request $request): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.sessions.view');
        $context = $this->cashContext($request);
        $session = EloquentCashSession::query()
            ->where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])
            ->where('status', 'open')
            ->orderByDesc('id')
            ->first();
        $operatorName = $session ? DB::table('users')->where('id', $session->user_id)->value('name') : null;

        return response()->json([
            'success' => true,
            'actor_user_id' => $context['user_id'],
            'session' => $session ? [
                'session_id' => (int) $session->id,
                'status' => $session->status,
                'opening_amount' => (float) $session->opening_amount,
                'expected_amount' => (float) $session->expected_amount,
                'currency' => strtoupper((string) $session->currency),
                'opened_at' => $session->opened_at?->toISOString(),
                'user_id' => (int) $session->user_id,
                'user_name' => $operatorName,
            ] : null,
        ]);
    }

    public function handoff(Request $request, int $session, HandoffCashSession $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.sessions.handoff');
        $context = $this->cashContext($request);
        $validated = $request->validate([
            'to_user_id' => 'required|integer|min:1',
            'denominations' => 'required|array|min:1|max:20',
            'denominations.*.denomination' => 'required|numeric|gt:0',
            'denominations.*.count' => 'required|integer|min:0|max:100000',
            'note' => 'nullable|string|max:1000',
        ]);
        $sessionRecord = EloquentCashSession::query()->whereKey($session)
            ->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->first();
        abort_unless($sessionRecord, 404);
        $currency = strtoupper((string) $sessionRecord->currency);
        try {
            $result = $useCase->execute($context + $validated + [
                'session_id' => $session, 'currency' => $currency,
                'can_approve_difference' => $request->user()?->hasPermission('cash.counts.approve') ?? false,
                'idempotency_key' => $this->idempotencyKey($request),
            ]);
            unset($result['replayed']);

            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function show(Request $request, int $session): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.sessions.view');
        $context = $this->cashContext($request);
        $record = EloquentCashSession::query()->whereKey($session)
            ->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->first();
        abort_unless($record, 404);

        $movements = DB::table('cash_movements as movement')
            ->leftJoin('users', 'users.id', '=', 'movement.user_id')
            ->where('movement.organization_id', $context['organization_id'])
            ->where('movement.site_id', $context['site_id'])
            ->where('movement.cash_session_id', $record->id)
            ->whereNull('movement.deleted_at')
            ->orderByDesc('movement.occurred_at')->orderByDesc('movement.id')->limit(100)
            ->get(['movement.id', 'movement.movement_type', 'movement.amount', 'movement.currency', 'movement.description', 'movement.reference_document', 'movement.reference_type', 'movement.user_id', 'users.name as user_name', 'movement.occurred_at']);

        $expenses = EloquentCashExpense::query()->where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])->where('cash_session_id', $record->id)
            ->latest('id')->limit(100)->get()->map(fn (EloquentCashExpense $expense): array => [
                'expense_id' => (int) $expense->id,
                'category' => $expense->category,
                'amount' => (float) $expense->amount,
                'currency' => $expense->currency,
                'description' => $expense->description,
                'evidence' => $expense->evidence,
                'support_url' => $expense->support_path ? route('api.cash.expenses.support', ['expense' => $expense->id]) : null,
                'status' => $expense->status,
                'created_by' => (int) $expense->created_by,
                'approved_by' => $expense->approved_by === null ? null : (int) $expense->approved_by,
                'cash_movement_id' => $expense->cash_movement_id,
                'created_at' => $expense->created_at?->toISOString(),
            ])->values();

        $counts = DB::table('cash_counts')->where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])->where('cash_session_id', $record->id)
            ->orderByDesc('id')->limit(20)->get();
        $handoffs = DB::table('cash_handoffs as handoff')
            ->leftJoin('users as from_user', 'from_user.id', '=', 'handoff.from_user_id')
            ->leftJoin('users as to_user', 'to_user.id', '=', 'handoff.to_user_id')
            ->where('handoff.organization_id', $context['organization_id'])
            ->where('handoff.site_id', $context['site_id'])->where('handoff.cash_session_id', $record->id)
            ->orderByDesc('handoff.id')->limit(20)
            ->get(['handoff.id', 'handoff.from_user_id', 'handoff.to_user_id', 'from_user.name as from_user_name', 'to_user.name as to_user_name', 'handoff.expected_amount', 'handoff.declared_amount', 'handoff.difference', 'handoff.denominations', 'handoff.note', 'handoff.status', 'handoff.created_at']);
        $cashiers = DB::table('users')
            ->join('organization_user', 'organization_user.user_id', '=', 'users.id')
            ->join('site_user', 'site_user.user_id', '=', 'users.id')
            ->where('organization_user.organization_id', $context['organization_id'])
            ->where('site_user.site_id', $context['site_id'])
            ->orderBy('users.name')->get(['users.id', 'users.name']);
        $cashiers = $cashiers->filter(function (object $cashier): bool {
            $user = User::query()->find($cashier->id);

            return $user?->hasPermission('cash.sessions.view') === true
                && $user->hasPermission('cash.movements.create');
        })->values();
        $operatorName = DB::table('users')->where('id', $record->user_id)->value('name');

        return response()->json([
            'success' => true,
            'session' => [
                'session_id' => (int) $record->id,
                'status' => $record->status,
                'user_id' => (int) $record->user_id,
                'user_name' => $operatorName,
                'opening_amount' => (float) $record->opening_amount,
                'expected_amount' => (float) $record->expected_amount,
                'declared_amount' => $record->declared_amount === null ? null : (float) $record->declared_amount,
                'difference' => $record->difference === null ? null : (float) $record->difference,
                'currency' => strtoupper((string) $record->currency),
                'opened_at' => $record->opened_at?->toISOString(),
                'closed_at' => $record->closed_at?->toISOString(),
            ],
            'movements' => $movements,
            'expenses' => $expenses,
            'counts' => $counts,
            'handoffs' => $handoffs,
            'cashiers' => $cashiers,
        ]);
    }

    public function open(Request $request, OpenCashSession $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.sessions.create');
        $context = $this->cashContext($request);
        $validated = $request->validate(['opening_amount' => 'required|numeric|min:0', 'currency' => 'nullable|string|size:3']);
        try {
            $result = $useCase->execute($context + $validated + ['idempotency_key' => $this->idempotencyKey($request)]);

            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function movement(Request $request, int $session, RegisterCashMovement $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.movements.create');
        $context = $this->cashContext($request);
        $validated = $request->validate([
            'movement_type' => 'required|in:income', 'amount' => 'required|numeric',
            'description' => 'required|string|max:1000', 'currency' => 'nullable|string|size:3',
            'reference_document' => 'nullable|string|max:255', 'reference_type' => 'nullable|string|max:255',
        ]);
        try {
            $result = $useCase->execute($context + $validated + ['session_id' => $session, 'require_session_owner' => true, 'idempotency_key' => $this->idempotencyKey($request)]);

            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function reverseMovement(Request $request, int $movement, ReverseCashMovement $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.movements.create');
        $context = $this->cashContext($request);
        try {
            $result = $useCase->execute($context + ['movement_id' => $movement, 'idempotency_key' => $this->idempotencyKey($request)]);

            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function count(Request $request, int $session, RegisterCashCount $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.counts.create');
        $context = $this->cashContext($request);
        $validated = $request->validate([
            'declared_amount' => 'required_without:denominations|nullable|numeric|min:0',
            'denominations' => 'required_without:declared_amount|nullable|array|min:1|max:20',
            'denominations.*.denomination' => 'required_with:denominations|numeric|gt:0',
            'denominations.*.count' => 'required_with:denominations|integer|min:0|max:100000',
            'evidence' => 'nullable|string|max:2000',
        ]);
        try {
            $result = $useCase->execute($context + $validated + ['session_id' => $session, 'idempotency_key' => $this->idempotencyKey($request)]);

            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function approve(Request $request, int $count, ApproveCashCount $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->cashContext($request);
        $cashCount = EloquentCashCount::query()->whereKey($count)->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->first();
        abort_unless($cashCount, 404);
        // Una diferencia requiere un segundo rol; un arqueo exacto puede ser confirmado por el cajero.
        if ((float) $cashCount->difference !== 0.0) {
            $this->requireCashPermission($request, 'cash.counts.approve');
        }
        try {
            $key = $this->idempotencyKey($request);
            $result = $useCase->execute($context + ['count_id' => $count, 'user_id' => $context['user_id'], 'idempotency_key' => $key, 'fingerprint' => hash('sha256', $key)]);

            return response()->json(['success' => true] + $result);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    private function idempotencyKey(Request $request): string
    {
        return (string) ($request->header('Idempotency-Key') ?: abort(422, 'Falta Idempotency-Key.'));
    }

    private function failure(CashOperationException $exception): JsonResponse
    {
        $status = match ($exception->error) {
            'cash_session_already_open', 'cash_session_not_open', 'cash_count_not_pending', 'cash_session_not_pending', 'idempotency_conflict' => 409,
            'cash_session_not_found', 'cash_count_not_found', 'cash_movement_not_found', 'cash_handoff_recipient_not_found' => 404,
            'cash_handoff_not_owner', 'cash_handoff_same_user', 'cash_handoff_difference_permission', 'cash_handoff_recipient_not_authorized', 'cash_session_not_owner' => 403,
            'invalid_amount' => 422,
            default => 422,
        };

        return response()->json(['error' => $exception->error, 'message' => $exception->getMessage()], $status);
    }
}
