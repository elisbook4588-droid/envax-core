<?php

namespace App\Domains\Pricing\Application;

use Illuminate\Support\Facades\DB;

/** Calculates a sale line's tax from the Pricing-owned product rule. */
class QuoteProductTax
{
    /** @return array{tax_code:?string,tax_rate_percent:float,tax_included:bool,taxable_amount:float,tax_amount:float,total_amount:float} */
    public function execute(int $organizationId, int $siteId, int $productId, float $priceAmount): array
    {
        $rule = DB::table('product_tax_rules')->where('organization_id', $organizationId)
            ->where('site_id', $siteId)->where('product_id', $productId)->first();

        $rate = $rule === null ? 0.0 : (float) $rule->tax_rate_percent;
        $included = $rule === null ? false : (bool) $rule->tax_included;

        if ($included && $rate > 0) {
            $taxableAmount = round($priceAmount / (1 + ($rate / 100)), 4);
            $taxAmount = round($priceAmount - $taxableAmount, 4);
            $totalAmount = round($priceAmount, 4);
        } else {
            $taxableAmount = round($priceAmount, 4);
            $taxAmount = round($taxableAmount * $rate / 100, 4);
            $totalAmount = round($taxableAmount + $taxAmount, 4);
        }

        return [
            'tax_code' => $rule?->tax_code,
            'tax_rate_percent' => $rate,
            'tax_included' => $included,
            'taxable_amount' => $taxableAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }
}
