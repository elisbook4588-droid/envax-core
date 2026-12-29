<?php

namespace App\Http\Controllers\Pricing;

use App\Domains\Pricing\Application\PriceQuoteException;
use App\Domains\Pricing\Application\QuoteProductPrice;
use App\Domains\Pricing\Application\QuoteProductTax;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductPriceQuoteController extends Controller
{
    public function show(Request $request, string $sku, QuoteProductPrice $quote, QuoteProductTax $taxQuote): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->hasPermission('pricing.quote') && $user->organization_id && $user->current_site_id, 403);
        $validated = $request->validate(['quantity' => 'required|numeric|gt:0', 'currency' => 'required|string|size:3']);
        $product = EloquentProduct::query()->where('organization_id', $user->organization_id)
            ->where('site_id', $user->current_site_id)->where('sku', $sku)->where('is_active', true)->first();
        abort_unless($product, 404);

        try {
            $price = $quote->execute(
                (int) $user->organization_id, (int) $user->current_site_id, (int) $product->id,
                (float) $validated['quantity'], strtoupper($validated['currency']),
            );
            $tax = $taxQuote->execute((int) $user->organization_id, (int) $user->current_site_id, (int) $product->id, $price['line_total']);

            return response()->json(['success' => true, 'sku' => $product->sku] + $price + $tax);
        } catch (PriceQuoteException $exception) {
            return response()->json(['error' => $exception->error, 'message' => $exception->getMessage()], 404);
        }
    }
}
