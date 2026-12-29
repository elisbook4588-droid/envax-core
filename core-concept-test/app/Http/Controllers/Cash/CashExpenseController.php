<?php

namespace App\Http\Controllers\Cash;

use App\Domains\Cashier\Application\CashExpenseWorkflow;
use App\Domains\Cashier\Application\CashOperationException;
use App\Domains\Cashier\Infrastructure\EloquentCashExpense;
use App\Http\Controllers\Cash\Concerns\AuthorizesCashContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashExpenseController extends Controller
{
    use AuthorizesCashContext;

    public function store(Request $request, int $session, CashExpenseWorkflow $workflow): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.expenses.create');
        $context = $this->cashContext($request);
        $validated = $request->validate([
            'category' => 'required|string|max:100', 'amount' => 'required|numeric|gt:0',
            'description' => 'required|string|max:1000', 'currency' => 'nullable|string|size:3', 'evidence' => 'nullable|string|max:1000',
        ]);
        try {
            $result = $workflow->request($context + $validated + ['session_id' => $session, 'idempotency_key' => $this->idempotencyKey($request)]);
            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    public function approve(Request $request, int $expense, CashExpenseWorkflow $workflow): JsonResponse
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.expenses.approve');
        $this->requireCashPermission($request, 'cash.movements.create');
        $context = $this->cashContext($request);
        try {
            $result = $workflow->approve($context + ['expense_id' => $expense, 'idempotency_key' => $this->idempotencyKey($request)]);
            return response()->json(['success' => true] + $result);
        } catch (CashOperationException $exception) {
            return $this->failure($exception);
        }
    }

    private function idempotencyKey(Request $request): string
    {
        $key = trim((string) $request->header('Idempotency-Key'));
        abort_if($key === '' || strlen($key) > 255, 422, 'Falta un Idempotency-Key válido.');
        return $key;
    }

    private function failure(CashOperationException $exception): JsonResponse
    {
        $status = match ($exception->error) {
            'cash_expense_not_found', 'cash_session_not_found' => 404,
            'cash_session_not_open', 'cash_expense_not_pending', 'idempotency_conflict' => 409,
            'cash_expense_self_approval' => 403,
            'invalid_amount' => 422,
            default => 422,
        };
        return response()->json(['success' => false, 'error' => $exception->error, 'message' => $exception->getMessage()], $status);
    }
}
