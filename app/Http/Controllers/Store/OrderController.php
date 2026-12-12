<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CreateOrderRequest;
use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\NumberingRange;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $customer = $request->user('customer');

        $orders = Order::query()
            ->with(['items', 'invoice:id,order_id,invoice_number,status'])
            ->where('customer_id', $customer->id)
            ->latest('ordered_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Store/Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $customer = $request->user('customer');
        abort_unless($order->customer_id === $customer->id, 403);

        $order->load(['items', 'invoice']);

        return Inertia::render('Store/Orders/Show', [
            'order' => $order,
            'customer' => $customer,
        ]);
    }

    public function store(CreateOrderRequest $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $validated = $request->validated();

        $order = DB::transaction(function () use ($customer, $validated) {
            $cart = Cart::where('customer_id', $customer->id)
                ->with('items')
                ->first();

            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Tu carrito está vacío.',
                ]);
            }

            $setting = StoreSetting::current();
            $taxRate = (float) $setting->tax_rate;
            $taxIncluded = (bool) $setting->tax_included;

            $lineRows = [];
            $rawAmount = 0.0;

            foreach ($cart->items as $cartItem) {
                $product = Product::lockForUpdate()->findOrFail($cartItem->product_id);

                if (! $product->is_active || ! $product->is_published) {
                    throw ValidationException::withMessages([
                        'cart' => "El producto \"{$product->name}\" ya no está disponible.",
                    ]);
                }

                $qty = (int) $cartItem->quantity;
                if ($qty > (int) $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Stock insuficiente para \"{$product->name}\". Disponible: {$product->stock}.",
                    ]);
                }

                $unitPrice = (float) $product->sale_price;
                $lineSubtotal = round($unitPrice * $qty, 2);
                $rawAmount += $lineSubtotal;

                $lineRows[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            if ($taxRate > 0) {
                if ($taxIncluded) {
                    $subtotal = round($rawAmount / (1 + ($taxRate / 100)), 2);
                    $taxAmount = round($rawAmount - $subtotal, 2);
                    $total = round($rawAmount, 2);
                } else {
                    $subtotal = round($rawAmount, 2);
                    $taxAmount = round($subtotal * ($taxRate / 100), 2);
                    $total = round($subtotal + $taxAmount, 2);
                }
            } else {
                $subtotal = round($rawAmount, 2);
                $taxAmount = 0.0;
                $total = $subtotal;
            }

            $nextSeq = NumberingRange::nextNumberFor('order');

            $createdOrder = Order::create([
                'order_number' => $nextSeq['number'],
                'numbering_range_id' => $nextSeq['range_id'],
                'customer_id' => $customer->id,
                'status' => 'pending',
                'stock_deducted' => true,
                'subtotal' => $subtotal,
                'discount_amount' => 0.00,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            foreach ($lineRows as $row) {
                /** @var Product $product */
                $product = $row['product'];
                $qty = $row['quantity'];
                $prevStock = (int) $product->stock;
                $newStock = $prevStock - $qty;

                OrderItem::create([
                    'order_id' => $createdOrder->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->internal_code,
                    'unit_price' => $row['unit_price'],
                    'quantity' => $qty,
                    'line_subtotal' => $row['line_subtotal'],
                ]);

                $product->update(['stock' => $newStock]);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'customer_id' => $customer->id,
                    'movement_type' => 'order_out',
                    'quantity_change' => -$qty,
                    'previous_stock' => $prevStock,
                    'new_stock' => $newStock,
                    'reference_type' => Order::class,
                    'reference_id' => $createdOrder->id,
                    'reason' => "Pedido {$createdOrder->order_number}",
                ]);
            }

            $cart->items()->delete();

            return $createdOrder;
        });

        return redirect()
            ->route('store.orders.show', $order->id)
            ->with('success', "Pedido {$order->order_number} generado correctamente.");
    }
}