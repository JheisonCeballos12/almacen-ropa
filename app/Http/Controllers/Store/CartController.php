<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(): Response
    {
        $customer = Auth::guard('customer')->user();

        $cart = Cart::query()
            ->with(['items.product.category'])
            ->firstOrCreate(['customer_id' => $customer->id]);

        $items = $cart->items->map(function (CartItem $item) {
            $product = $item->product;
            $unitPrice = (float) ($product?->sale_price ?? 0);
            $lineSubtotal = round($unitPrice * (int) $item->quantity, 2);

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'quantity' => (int) $item->quantity,
                'unit_price' => $unitPrice,
                'line_subtotal' => $lineSubtotal,
                'product' => $product ? [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'internal_code' => $product->internal_code,
                    'stock' => (int) $product->stock,
                    'is_active' => (bool) $product->is_active,
                    'is_published' => (bool) $product->is_published,
                    'main_image_path' => $product->main_image_path,
                    'category' => $product->category?->name,
                ] : null,
            ];
        });

        $subtotal = round((float) $items->sum('line_subtotal'), 2);

        return Inertia::render('Store/Cart', [
            'cart' => [
                'id' => $cart->id,
                'items' => $items,
                'subtotal' => $subtotal,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $customer = Auth::guard('customer')->user();

        DB::transaction(function () use ($customer, $data) {
            $product = Product::query()->lockForUpdate()->findOrFail($data['product_id']);

            if (! $product->is_active || ! $product->is_published) {
                throw ValidationException::withMessages([
                    'product_id' => 'Este producto no está disponible actualmente.',
                ]);
            }

            $cart = Cart::query()->firstOrCreate(['customer_id' => $customer->id]);
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->first();

            $newQuantity = ($item ? (int) $item->quantity : 0) + (int) $data['quantity'];

            if ($newQuantity > (int) $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Solo hay {$product->stock} unidades disponibles de {$product->name}.",
                ]);
            }

            if ($item) {
                $item->update(['quantity' => $newQuantity]);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => (int) $data['quantity'],
                ]);
            }
        });

        return back()->with('success', 'Producto agregado al carrito.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        $cart = Cart::query()->where('customer_id', $customer->id)->firstOrFail();

        if ((int) $cartItem->cart_id !== (int) $cart->id) {
            abort(403);
        }

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($cartItem, $data) {
            $product = Product::query()->lockForUpdate()->findOrFail($cartItem->product_id);

            if ((int) $data['quantity'] > (int) $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock máximo disponible para {$product->name}: {$product->stock}.",
                ]);
            }

            $cartItem->update(['quantity' => (int) $data['quantity']]);
        });

        return back()->with('success', 'Cantidad actualizada.');
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        $cart = Cart::query()->where('customer_id', $customer->id)->firstOrFail();

        if ((int) $cartItem->cart_id !== (int) $cart->id) {
            abort(403);
        }

        $cartItem->delete();

        return back()->with('success', 'Producto eliminado del carrito.');
    }
}