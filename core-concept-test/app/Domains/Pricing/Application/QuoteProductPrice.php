<?php

namespace App\Domains\Pricing\Application;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuoteProductPrice
{
    /** @return array{price_tier_id:int,minimum_quantity:float,unit_price:float,quantity:float,line_total:float,currency:string} */
    public function execute(int $organizationId, int $siteId, int $productId, float $quantity, string $currency): array
    {
        if (! is_finite($quantity) || $quantity <= 0) {
            throw new PriceQuoteException('invalid_quantity', 'La cantidad debe ser mayor que cero.');
        }

        $currency = strtoupper($currency);
        $now = Carbon::now();
        $tier = DB::table('product_price_tiers')->where('organization_id', $organizationId)
            ->where('site_id', $siteId)->where('product_id', $productId)->where('currency', $currency)
            ->where('is_active', true)->where('minimum_quantity', '<=', $quantity)
            ->where(fn ($query) => $query->whereNull('active_from')->orWhere('active_from', '<=', $now))
            ->where(fn ($query) => $query->whereNull('active_until')->orWhere('active_until', '>', $now))
            ->orderByDesc('minimum_quantity')->first();

        if (! $tier) {
            throw new PriceQuoteException('price_not_found', 'No hay un precio activo para la cantidad y moneda solicitadas.');
        }

        $unitPrice = round((float) $tier->unit_price, 4);
        return [
            'price_tier_id' => (int) $tier->id,
            'minimum_quantity' => (float) $tier->minimum_quantity,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => round($unitPrice * $quantity, 4),
            'currency' => $currency,
        ];
    }
}
