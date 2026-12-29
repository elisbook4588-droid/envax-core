<?php

namespace App\Http\Controllers\Cash;

use App\Domains\Cashier\Application\CashOperationException;
use App\Domains\Cashier\Application\OpenCashSession;
use App\Domains\Cashier\Application\RegisterCashCount;
use App\Domains\Cashier\Application\RegisterCashMovement;
use App\Domains\Cashier\Application\ReverseCashMovement;
use App\Domains\Cashier\Infrastructure\EloquentCashCount;
use App\Http\Controllers\Cash\Concerns\AuthorizesCashContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionController extends Controller
{
    use AuthorizesCashContext;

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
            'movement_type' => 'required|in:income,expense', 'amount' => 'required|numeric',
            'description' => 'required|string|max:1000', 'currency' => 'nullable|string|size:3',
            'reference_document' => 'nullable|string|max:255', 'reference_type' => 'nullable|string|max:255',
        ]);
        try {
            $result = $useCase->execute($context + $validated + ['session_id' => $session, 'idempotency_key' => $this->idempotencyKey($request)]);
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
        $validated = $request->validate(['declared_amount' => 'required|numeric|min:0', 'evidence' => 'nullable|string|max:2000']);
        try {
            $result = $useCase->execute($context + $validated + ['session_id' => $session, 'idempotency_key' => $this->idempotencyKey($request)]);
            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function approve(Request $request, int $count, \App\Domains\Cashier\Application\ApproveCashCount $useCase): JsonResponse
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
            'cash_session_not_found', 'cash_count_not_found', 'cash_movement_not_found' => 404,
            'invalid_amount' => 422,
            default => 422,
        };
        return response()->json(['error' => $exception->error, 'message' => $exception->getMessage()], $status);
    }
}
