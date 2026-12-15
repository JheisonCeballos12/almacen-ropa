<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $products = Product::query()
            ->with('category:id,name')
            ->orderBy('name')
            ->get([
                'id',
                'category_id',
                'internal_code',
                'barcode',
                'name',
                'size',
                'color',
                'cost_price',
                'sale_price',
                'stock',
                'min_stock',
                'is_active',
            ]);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Admin/Inventory/Index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'category_id' => (string) $request->query('category_id', ''),
                'stock_status' => (string) $request->query('stock_status', 'all'),
            ],
        ]);
    }

    public function kardex(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $productId = $request->query('product_id', '');
        $movementType = trim((string) $request->query('movement_type', ''));

        $movements = InventoryMovement::query()
            ->with(['product:id,internal_code,name', 'user:id,name'])
            ->when($productId !== '' && $productId !== null, fn ($q) => $q->where('product_id', (int) $productId))
            ->when($movementType !== '', fn ($q) => $q->where('movement_type', $movementType))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($pq) use ($search) {
                            $pq->where('name', 'like', "%{$search}%")
                                ->orWhere('internal_code', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $products = Product::query()
            ->orderBy('name')
            ->get(['id', 'internal_code', 'name']);

        return Inertia::render('Admin/Inventory/Kardex', [
            'movements' => $movements,
            'products' => $products,
            'filters' => [
                'search' => $search,
                'product_id' => $productId ? (string) $productId : '',
                'movement_type' => $movementType,
            ],
        ]);
    }
}