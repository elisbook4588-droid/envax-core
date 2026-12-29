<?php

namespace App\Http\Controllers\Warehouse;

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

            return [
                'id' => $product->id, 'sku' => $product->sku, 'name' => $product->name,
                'barcode' => $product->external_trade_item_id, 'unit' => $product->uom,
                'active' => $product->is_active, 'reference_cost' => (float) $product->cost,
                'stock_on_hand' => (float) $stock->on_hand, 'stock_available' => (float) $stock->available,
                'prices' => $prices->map(fn ($price) => [
                    'minimum_quantity' => (float) $price->minimum_quantity,
                    'unit_price' => (float) $price->unit_price, 'currency' => $price->currency,
                ])->values(),
            ];
        })->values();

        return response()->json(['success' => true, 'products' => $items]);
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
