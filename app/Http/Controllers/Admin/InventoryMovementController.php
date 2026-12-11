<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInventoryMovementRequest;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InventoryMovementController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $productId = $request->query('product_id', '');
        $movementType = $request->query('movement_type', '');
        $dateFrom = $request->query('date_from', '');
        $dateTo = $request->query('date_to', '');

        $movements = InventoryMovement::query()
            ->with([
                'product:id,name,internal_code,stock,min_stock',
                'user:id,name',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($pq) use ($search) {
                            $pq->where('name', 'like', "%{$search}%")
                                ->orWhere('internal_code', 'like', "%{$search}%");
                        });
                });
            })
            ->when($productId !== '', fn ($q) => $q->where('product_id', $productId))
            ->when($movementType !== '', fn ($q) => $q->where('movement_type', $movementType))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $products = Product::orderBy('name')
            ->get(['id', 'name', 'internal_code', 'stock', 'min_stock']);

        $lowStockProducts = Product::with('category:id,name')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get(['id', 'category_id', 'name', 'internal_code', 'stock', 'min_stock']);

        return Inertia::render('Admin/Inventory/Index', [
            'movements' => $movements,
            'products' => $products,
            'lowStockProducts' => $lowStockProducts,
            'filters' => [
                'search' => $search,
                'product_id' => $productId,
                'movement_type' => $movementType,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function store(StoreInventoryMovementRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $product = Product::lockForUpdate()->findOrFail($validated['product_id']);
            $previousStock = (int) $product->stock;
            $qty = (int) $validated['quantity'];
            $type = $validated['movement_type'];

            $isOutgoing = $type === 'adjustment_out';
            $quantityChange = $isOutgoing ? -$qty : $qty;
            $newStock = $previousStock + $quantityChange;

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente para realizar la salida. Stock actual: {$previousStock} unidades.",
                ]);
            }

            $product->update([
                'stock' => $newStock,
            ]);

            InventoryMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user('web')->id,
                'movement_type' => $type,
                'quantity_change' => $quantityChange,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'reference_type' => 'manual_adjustment',
                'reference_id' => $product->id,
                'reason' => trim($validated['reason']),
            ]);
        });

        return back()->with('success', 'Movimiento de inventario registrado y existencias actualizadas.');
    }
}