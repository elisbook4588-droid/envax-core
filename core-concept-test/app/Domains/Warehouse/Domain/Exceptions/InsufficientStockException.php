<?php

namespace App\Domains\Warehouse\Domain\Exceptions;

/**
 * Excepción de dominio: stock insuficiente para una salida.
 * Error tipado (no excepción genérica 500).
 */
class InsufficientStockException extends \DomainException
{
    public static function forProduct(int $productId, float $requested, float $available): self
    {
        return new self(
            sprintf(
                'Producto %d: stock insuficiente. Solicitado %.4f, disponible %.4f.',
                $productId,
                $requested,
                $available,
            ),
        );
    }
}
