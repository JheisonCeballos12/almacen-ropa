<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response
    {
        $customer = $request->user('customer');
        $cart = Cart::firstOrCreate(['customer_id' => $customer->id]);

        $items = $cart->items()
            ->with(['product.category:id,name'])
            ->get()
            ->map(function (CartItem $item) {
                $unitPrice = (float) ($item->product?->sale_price ?? 0);
                $lineSubtotal = round($unitPrice * $item->quantity, 2);

                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'line_subtotal' => $lineSubtotal,
                    'product' => $item->product ? [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'slug' => $item->product->slug,
                        'size' => $item->product->size,
                        'color' => $item->product->color,
                        'sale_price' => $item->product->sale_price,
                        'stock' => $item->product->stock,
                        'is_active' => $item->product->is_active,
                        'is_published' => $item->product->is_published,
                        'main_image_url' => $item->product->main_image_url,
                        'category_name' => $item->product->category?->name,
                    ] : null,
                ];
            });

        $subtotal = round($items->sum('line_subtotal'), 2);

        return Inertia::render('Store/Cart', [
            'items' => $items,
            'subtotal' => $subtotal,
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $customer = $request->user('customer');

        DB::transaction(function () use ($customer, $validated) {
            $product = Product::lockForUpdate()->findOrFail($validated['product_id']);

            if (! $product->is_active || ! $product->is_published) {
                throw ValidationException::withMessages([
                    'quantity' => 'Este producto no está disponible actualmente.',
                ]);
            }

            $cart = Cart::firstOrCreate(['customer_id' => $customer->id]);
            $item = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $newQty = ($item?->quantity ?? 0) + (int) $validated['quantity'];

            if ($newQty > (int) $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Solo hay {$product->stock} unidades disponibles de {$product->name}.",
                ]);
            }

            if ($item) {
                $item->update(['quantity' => $newQty]);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => $newQty,
                ]);
            }
        });

        return back()->with('success', 'Producto agregado al carrito.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $customer = $request->user('customer');
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($customer, $cartItem, $validated) {
            $lockedItem = CartItem::where('id', $cartItem->id)
                ->whereHas('cart', fn ($q) => $q->where('customer_id', $customer->id))
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::lockForUpdate()->findOrFail($lockedItem->product_id);
            $qty = (int) $validated['quantity'];

            if ($qty > (int) $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock máximo disponible: {$product->stock} unidades.",
                ]);
            }

            $lockedItem->update(['quantity' => $qty]);
        });

        return back()->with('success', 'Cantidad actualizada.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $customer = $request->user('customer');

        $item = CartItem::where('id', $cartItem->id)
            ->whereHas('cart', fn ($q) => $q->where('customer_id', $customer->id))
            ->firstOrFail();

        $item->delete();

        return back()->with('success', 'Producto eliminado del carrito.');
    }
}