<?php

namespace App\Domains\Warehouse\Domain\Exceptions;

/**
 * Excepción de dominio: movimiento de inventario inválido.
 */
class InvalidMovementException extends \DomainException
{
    public static function negativeQuantityWithoutReason(): self
    {
        return new self('Cantidad negativa sin motivo válido para movimiento de entrada.');
    }

    public static function zeroQuantity(): self
    {
        return new self('La cantidad del movimiento no puede ser cero.');
    }
}
