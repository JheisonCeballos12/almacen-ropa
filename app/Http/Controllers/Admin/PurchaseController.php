<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $purchases = Purchase::query()
            ->with(['supplier:id,name,document_number,city', 'user:id,name', 'items.product:id,internal_code,name'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where('purchase_number', 'like', "%{$search}%")
                    ->orWhere('reference_document', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->latest('purchased_at')
            ->paginate(12)
            ->withQueryString();

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'document_number', 'city', 'phone']);

        $products = Product::query()
            ->orderBy('name')
            ->get(['id', 'internal_code', 'name', 'stock', 'cost_price', 'sale_price']);

        return Inertia::render('Admin/Purchases/Index', [
            'purchases' => $purchases,
            'suppliers' => $suppliers,
            'products' => $products,
            'filters' => ['search' => $search],
        ]);
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'document_number' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        Supplier::create($data + ['is_active' => true]);

        return back()->with('success', "Proveedor {$data['name']} registrado correctamente.");
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'reference_document' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.unit_sale_price' => ['required', 'numeric', 'min:0'],
        ]);

        $adminUser = $request->user('web');

        $purchase = DB::transaction(function () use ($data, $adminUser) {
            $nextId = (int) (Purchase::max('id') ?? 0) + 1;
            $purchaseNumber = 'CMP-'.str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);

            $totalCost = 0.0;
            $prepared = [];

            foreach ($data['items'] as $row) {
                $qty = (int) $row['quantity'];
                $unitCost = round((float) $row['unit_cost'], 2);
                $unitSale = round((float) $row['unit_sale_price'], 2);
                $lineTotal = round($unitCost * $qty, 2);
                $totalCost = round($totalCost + $lineTotal, 2);

                $prepared[] = [
                    'product_id' => (int) $row['product_id'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'unit_sale_price' => $unitSale,
                    'line_total' => $lineTotal,
                ];
            }

            $createdPurchase = Purchase::create([
                'purchase_number' => $purchaseNumber,
                'supplier_id' => (int) $data['supplier_id'],
                'user_id' => $adminUser?->id,
                'reference_document' => $data['reference_document'] ?? null,
                'total_cost' => $totalCost,
                'notes' => $data['notes'] ?? null,
                'purchased_at' => now(),
            ]);

            foreach ($prepared as $item) {
                PurchaseItem::create([
                    'purchase_id' => $createdPurchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'unit_sale_price' => $item['unit_sale_price'],
                    'line_total' => $item['line_total'],
                ]);

                /** @var Product $product */
                $product = Product::query()->lockForUpdate()->findOrFail($item['product_id']);
                $prevStock = (int) $product->stock;
                $newStock = $prevStock + $item['quantity'];

                $product->update([
                    'stock' => $newStock,
                    'cost_price' => $item['unit_cost'],
                    'sale_price' => $item['unit_sale_price'],
                ]);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $adminUser?->id,
                    'movement_type' => 'purchase_in',
                    'quantity_change' => $item['quantity'],
                    'previous_stock' => $prevStock,
                    'new_stock' => $newStock,
                    'reference_type' => 'purchase',
                    'reference_id' => $createdPurchase->id,
                    'reason' => "Compra {$createdPurchase->purchase_number}",
                ]);
            }

            return $createdPurchase;
        });

        return back()->with('success', "Compra {$purchase->purchase_number} registrada. Inventario y precios actualizados.");
    }
}