<?php

namespace App\Domains\Cashier\Application;

class CashDenominations
{
    /** @param array<int,array{denomination:int|float,count:int}> $rows @return array<int,array{denomination:float,count:int}> */
    public function normalize(array $rows, string $currency): array
    {
        if ($rows === []) {
            return [];
        }

        $supported = match (strtoupper($currency)) {
            'COP' => [50, 100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000],
            'USD' => [0.01, 0.05, 0.1, 0.25, 0.5, 1, 5, 10, 20, 50, 100],
            default => throw new CashOperationException('invalid_denomination', 'No hay denominaciones configuradas para esta moneda.'),
        };

        $normalized = [];
        foreach ($rows as $row) {
            $denomination = round((float) ($row['denomination'] ?? 0), 4);
            $count = (int) ($row['count'] ?? -1);
            if (! in_array($denomination, array_map('floatval', $supported), true) || $count < 0 || $count > 100000) {
                throw new CashOperationException('invalid_denomination', 'La denominación o cantidad del arqueo no es válida.');
            }
            if ($count > 0) {
                $normalized[] = ['denomination' => $denomination, 'count' => $count];
            }
        }

        if ($normalized === []) {
            throw new CashOperationException('invalid_denomination', 'Registra al menos una denominación con cantidad mayor que cero.');
        }

        usort($normalized, fn (array $a, array $b): int => $a['denomination'] <=> $b['denomination']);

        return $normalized;
    }

    /** @param array<int,array{denomination:float,count:int}> $rows */
    public function total(array $rows): float
    {
        return round(array_sum(array_map(fn (array $row): float => $row['denomination'] * $row['count'], $rows)), 4);
    }
}
