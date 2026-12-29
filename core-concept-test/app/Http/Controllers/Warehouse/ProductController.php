<?php

namespace App\Http\Controllers\Warehouse;

use App\Domains\Core\Application\AuditLogger;
use App\Domains\Warehouse\Application\GetStockBalance;
use App\Domains\Warehouse\Domain\Exceptions\ProductNotFoundBySkuException;
use App\Domains\Warehouse\Infrastructure\EloquentProduct;
use App\Domains\Warehouse\Infrastructure\EloquentStockRepository;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Warehouse\Concerns\AuthorizesWarehouseContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controlador de productos de Warehouse.
 *
 * Rutas:
 *   POST /api/v1/warehouse/products
 *   GET  /api/v1/warehouse/products/{sku}
 *
 * Regla C-04: Producto es SKU físico de WMS, no precio ni costo contable.
 *
 * @see docs/architecture/DEPENDENCY-RULES.md
 */
class ProductController extends Controller
{
    use AuthorizesWarehouseContext;

    public function index(Request $request): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);
        $query = trim((string) $request->query('q', ''));

        $products = EloquentProduct::query()
            ->where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])
            ->where('is_active', true)
            ->when($query !== '', function ($builder) use ($query): void {
                $pattern = '%'.mb_strtolower($query).'%';
                $builder->where(fn ($match) => $match
                    ->whereRaw('LOWER(sku) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(brand, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(external_trade_item_id) LIKE ?', [$pattern]));
            })
            ->orderBy('name')->limit(100)->get();

        $items = $products->map(function (EloquentProduct $product) use ($context): array {
            $stock = DB::table('stock_balances')->where('organization_id', $context['organization_id'])
                ->where('site_id', $context['site_id'])->where('product_id', $product->id)
                ->selectRaw('COALESCE(SUM(quantity_on_hand), 0) as on_hand, COALESCE(SUM(quantity_available), 0) as available')->first();
            $prices = DB::table('product_price_tiers')->where('organization_id', $context['organization_id'])
                ->where('site_id', $context['site_id'])->where('product_id', $product->id)
                ->where('is_active', true)->where(fn ($q) => $q->whereNull('active_from')->orWhere('active_from', '<=', now()))
                ->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>', now()))
                ->orderBy('currency')->orderBy('minimum_quantity')->get(['minimum_quantity', 'unit_price', 'currency']);
            $taxRule = DB::table('product_tax_rules')->where('organization_id', $context['organization_id'])
                ->where('site_id', $context['site_id'])->where('product_id', $product->id)->first();

            return [
                'id' => $product->id, 'sku' => $product->sku, 'name' => $product->name,
                'barcode' => $product->external_trade_item_id, 'unit' => $product->uom,
                'active' => $product->is_active, 'reference_cost' => (float) $product->cost,
                'brand' => $product->brand, 'categories' => $product->categories ?? [],
                'tax_code' => $taxRule?->tax_code,
                'tax_rate_percent' => $taxRule === null ? null : (float) $taxRule->tax_rate_percent,
                'tax_included' => $taxRule === null ? null : (bool) $taxRule->tax_included,
                'low_stock_threshold' => $product->low_stock_threshold === null ? null : (float) $product->low_stock_threshold,
                'packaging_units' => $product->packaging_units ?? [[
                    'code' => $product->uom, 'label' => $product->uom,
                    'factor' => 1, 'barcode' => $product->external_trade_item_id, 'is_base' => true,
                ]],
                'stock_on_hand' => (float) $stock->on_hand, 'stock_available' => (float) $stock->available,
                'prices' => $prices->map(fn ($price) => [
                    'minimum_quantity' => (float) $price->minimum_quantity,
                    'unit_price' => (float) $price->unit_price, 'currency' => $price->currency,
                ])->values(),
            ];
        })->values();

        return response()->json(['success' => true, 'products' => $items]);
    }

    public function updateCommercialProfile(string $sku, Request $request, AuditLogger $audit): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);
        $this->requireWarehousePermission($request, 'catalog.products.manage');

        $data = $request->validate([
            'brand' => 'nullable|string|max:120',
            'categories' => 'present|array|max:12',
            'categories.*' => 'required|string|max:100|distinct:ignore_case',
            'tax_code' => 'nullable|string|max:40',
            'tax_rate_percent' => 'nullable|numeric|between:0,100',
            'tax_included' => 'nullable|boolean',
            'low_stock_threshold' => 'nullable|numeric|gte:0',
            'packaging_units' => 'required|array|min:1|max:12',
            'packaging_units.*.code' => 'required|string|max:16|distinct:ignore_case',
            'packaging_units.*.label' => 'required|string|max:80',
            'packaging_units.*.factor' => 'required|numeric|gt:0',
            'packaging_units.*.barcode' => 'nullable|string|max:100|distinct:ignore_case',
            'packaging_units.*.is_base' => 'required|boolean',
        ]);

        $taxConfigured = filled(trim((string) ($data['tax_code'] ?? '')));
        if ($taxConfigured && (! array_key_exists('tax_rate_percent', $data) || ! array_key_exists('tax_included', $data))) {
            return response()->json([
                'error' => 'incomplete_tax_profile',
                'message' => 'Para configurar impuesto, indicá tasa y si el precio ya lo incluye.',
            ], 422);
        }

        $product = EloquentProduct::query()
            ->where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])
            ->where('sku', $sku)
            ->firstOrFail();

        $baseUnits = collect($data['packaging_units'])->filter(fn (array $unit): bool => (bool) $unit['is_base']);
        if ($baseUnits->count() !== 1 || (float) $baseUnits->first()['factor'] !== 1.0
            || strtoupper($baseUnits->first()['code']) !== strtoupper($product->uom)) {
            return response()->json([
                'error' => 'invalid_base_unit',
                'message' => 'La unidad base debe coincidir con la unidad del SKU y usar factor 1.',
            ], 422);
        }

        $oldTaxRule = DB::table('product_tax_rules')->where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])->where('product_id', $product->id)->first();
        $oldValues = [
            'brand' => $product->brand,
            'categories' => $product->categories ?? [],
            'tax_code' => $oldTaxRule?->tax_code,
            'tax_rate_percent' => $oldTaxRule?->tax_rate_percent,
            'tax_included' => $oldTaxRule?->tax_included,
            'low_stock_threshold' => $product->low_stock_threshold,
            'packaging_units' => $product->packaging_units,
        ];
        $newValues = [
            'brand' => filled($data['brand'] ?? null) ? trim($data['brand']) : null,
            'categories' => collect($data['categories'])->map(fn (string $label): string => trim($label))->filter()->unique(fn (string $label): string => mb_strtolower($label))->values()->all(),
            'tax_code' => $taxConfigured ? trim($data['tax_code']) : null,
            'tax_rate_percent' => $taxConfigured ? $data['tax_rate_percent'] : null,
            'tax_included' => $taxConfigured ? (bool) $data['tax_included'] : null,
            'low_stock_threshold' => $data['low_stock_threshold'] ?? null,
            'packaging_units' => array_values($data['packaging_units']),
        ];

        DB::transaction(function () use ($product, $oldValues, $newValues, $taxConfigured, $audit, $context, $request): void {
            $product->fill([
                'brand' => $newValues['brand'],
                'categories' => $newValues['categories'],
                'low_stock_threshold' => $newValues['low_stock_threshold'],
                'packaging_units' => $newValues['packaging_units'],
            ])->save();
            $taxScope = [
                'organization_id' => $context['organization_id'],
                'site_id' => $context['site_id'],
                'product_id' => $product->id,
            ];
            if ($taxConfigured) {
                $taxValues = [
                    'tax_code' => $newValues['tax_code'],
                    'tax_rate_percent' => $newValues['tax_rate_percent'],
                    'tax_included' => $newValues['tax_included'],
                    'updated_at' => now(),
                ];
                if ($oldValues['tax_code'] === null) {
                    DB::table('product_tax_rules')->insert($taxScope + $taxValues + ['created_at' => now()]);
                } else {
                    DB::table('product_tax_rules')->where($taxScope)->update($taxValues);
                }
            } else {
                DB::table('product_tax_rules')->where($taxScope)->delete();
            }
            $audit->log('catalog.product_profile.updated', [
                'organization_id' => $context['organization_id'],
                'user_id' => $context['user_id'],
                'subject_type' => 'product',
                'subject_id' => $product->id,
                'subject_reference' => $product->sku,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ], $oldValues, $newValues);
        });

        return response()->json(['success' => true, 'product' => [
            'id' => $product->id, 'sku' => $product->sku, 'name' => $product->name,
        ] + $newValues]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);
        // El permiso es evaluado por User::hasPermission sobre roles y permisos
        // Eloquent existentes; no se acepta una autoridad enviada por el cliente.
        $this->requireWarehousePermission($request, 'warehouse.products.create');

        $validated = $request->validate([
            'sku' => 'required|string|max:100',
            'name' => 'required|string|max:255',
            'external_trade_item_id' => 'nullable|string|max:100',
            'uom' => 'nullable|string|max:10',
        ]);

        // Evitar SKU duplicado dentro de la organización/sede
        $exists = EloquentProduct::where('organization_id', $context['organization_id'])
            ->where('site_id', $context['site_id'])
            ->where('sku', $validated['sku'])
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return response()->json([
                'error' => 'duplicate_sku',
                'message' => 'Ya existe un producto con ese SKU en esta organización/sede.',
            ], 409);
        }

        $product = EloquentProduct::create([
            'organization_id' => $context['organization_id'],
            'site_id' => $context['site_id'],
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'external_trade_item_id' => $validated['external_trade_item_id'] ?? null,
            'uom' => $validated['uom'] ?? 'UN',
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'uom' => $product->uom,
            ],
        ], 201);
    }

    public function show(string $sku, Request $request, EloquentStockRepository $repository): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);

        try {
            $product = $repository->findProductBySku(
                $context['organization_id'],
                $context['site_id'],
                $sku,
            );

            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'uom' => $product->uom,
                    'is_active' => $product->isActive,
                ],
            ]);
        } catch (ProductNotFoundBySkuException $e) {
            return response()->json([
                'error' => 'product_not_found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function balance(int $product, Request $request, GetStockBalance $useCase): JsonResponse
    {
        $this->rejectClientContext($request);
        $context = $this->warehouseContext($request);

        $validated = $request->validate([
            'location' => 'nullable|string',
            'lot_serial' => 'nullable|string',
        ]);

        $result = $useCase->execute(array_merge($validated, $context, [
            'product_id' => $product,
        ]));

        if (! $result['success']) {
            return response()->json([
                'error' => $result['error'],
                'message' => $result['message'],
            ], $result['error'] === 'product_not_found' ? 404 : 422);
        }

        return response()->json([
            'success' => true,
            'balance' => $result['balance'],
        ]);
    }
}
