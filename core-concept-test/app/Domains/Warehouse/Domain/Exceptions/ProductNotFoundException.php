<?php

namespace App\Domains\Warehouse\Domain\Exceptions;

/**
 * Excepción de dominio: producto no encontrado.
 */
class ProductNotFoundException extends \DomainException
{
    public static function forId(int $productId): self
    {
        return new self(sprintf('Producto %d no encontrado.', $productId));
    }

    public static function forSku(string $sku): self
    {
        return new self(sprintf('Producto con SKU "%s" no encontrado.', $sku));
    }
}
