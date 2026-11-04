<?php

namespace App\Domains\Warehouse\Domain\Exceptions;

/**
 * Excepción de dominio: producto no encontrado por SKU.
 */
class ProductNotFoundBySkuException extends \DomainException
{
    public static function forSku(string $sku): self
    {
        return new self(sprintf('Producto con SKU "%s" no encontrado.', $sku));
    }
}
