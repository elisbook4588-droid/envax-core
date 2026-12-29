<?php

namespace App\Http\Controllers\Cash;

use App\Domains\Cashier\Application\CashExpenseWorkflow;
use App\Domains\Cashier\Application\CashOperationException;
use App\Domains\Cashier\Infrastructure\EloquentCashExpense;
use App\Http\Controllers\Cash\Concerns\AuthorizesCashContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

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
            'support' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);
        $file = $request->file('support');
        $path = $file?->store('cash-expenses/'.$context['organization_id'].'/'.$context['site_id'], 'local');
        if ($file && ! $path) {
            abort(500, 'No se pudo guardar el soporte del gasto.');
        }
        try {
            $result = $workflow->request($context + $validated + [
                'session_id' => $session,
                'idempotency_key' => $this->idempotencyKey($request),
                'support_path' => $path,
                'support_sha256' => $file ? hash_file('sha256', $file->getRealPath()) : null,
            ]);
            if (($result['replayed'] ?? false) && $path) {
                Storage::disk('local')->delete($path);
            }
            unset($result['replayed']);

            return response()->json(['success' => true] + $result, 201);
        } catch (CashOperationException $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            return $this->failure($exception);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function support(Request $request, int $expense): mixed
    {
        $this->rejectClientContext($request);
        $this->requireCashPermission($request, 'cash.sessions.view');
        $context = $this->cashContext($request);
        $record = EloquentCashExpense::query()->whereKey($expense)
            ->where('organization_id', $context['organization_id'])->where('site_id', $context['site_id'])->first();
        abort_unless($record?->support_path && Storage::disk('local')->exists($record->support_path), 404);

        return Storage::disk('local')->download($record->support_path, 'soporte-gasto-'.$record->id.'.'.pathinfo($record->support_path, PATHINFO_EXTENSION));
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
            'cash_expense_self_approval', 'cash_session_not_owner' => 403,
            'invalid_amount' => 422,
            default => 422,
        };

        return response()->json(['success' => false, 'error' => $exception->error, 'message' => $exception->getMessage()], $status);
    }
}
