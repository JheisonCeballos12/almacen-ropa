<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\InventoryMovement;
use App\Models\NumberingRange;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(): Response
    {
        $customer = Auth::guard('customer')->user();

        $orders = Order::query()
            ->with('items')
            ->where('customer_id', $customer->id)
            ->latest('ordered_at')
            ->latest('id')
            ->paginate(10);

        return Inertia::render('Store/Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(Order $order): Response
    {
        $customer = Auth::guard('customer')->user();

        if ((int) $order->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $order->load('items');

        return Inertia::render('Store/Orders/Show', [
            'order' => $order,
            'customer' => $customer,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = Auth::guard('customer')->user();

        $order = DB::transaction(function () use ($customer, $data) {
            $cart = Cart::query()
                ->with('items')
                ->where('customer_id', $customer->id)
                ->first();

            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Tu carrito está vacío. Agrega productos antes de enviar el pedido.',
                ]);
            }

            $preparedItems = [];
            $rawAmount = 0.0;

            foreach ($cart->items as $cartItem) {
                $product = Product::query()->lockForUpdate()->findOrFail($cartItem->product_id);
                $qty = (int) $cartItem->quantity;

                if (! $product->is_active || ! $product->is_published) {
                    throw ValidationException::withMessages([
                        'cart' => "El producto {$product->name} ya no está disponible.",
                    ]);
                }

                if ($qty > (int) $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Stock insuficiente para {$product->name} (disponible: {$product->stock}, solicitado: {$qty}).",
                    ]);
                }

                $unitPrice = round((float) $product->sale_price, 2);
                $lineSubtotal = round($unitPrice * $qty, 2);
                $rawAmount = round($rawAmount + $lineSubtotal, 2);

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            $range = NumberingRange::query()
                ->where('document_type', 'order')
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $orderNumberId = null;
            if ($range) {
                $nextNumber = (int) $range->current_number > 0
                    ? (int) $range->current_number + 1
                    : (int) $range->start_number;

                if ($nextNumber > (int) $range->end_number) {
                    throw ValidationException::withMessages([
                        'cart' => 'El rango de numeración de pedidos ha alcanzado su límite.',
                    ]);
                }

                $range->update(['current_number' => $nextNumber]);
                $orderNumberId = $range->id;
                $orderNumber = $range->prefix.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
            } else {
                $orderNumber = 'PED-'.now()->format('YmdHis').'-'.$customer->id;
            }

            $setting = StoreSetting::current();
            $taxRate = (float) ($setting->tax_rate ?? 0);
            $taxIncluded = (bool) ($setting->tax_included ?? false);

            if ($taxRate > 0) {
                if ($taxIncluded) {
                    $total = round($rawAmount, 2);
                    $subtotal = round($total / (1 + ($taxRate / 100)), 2);
                    $taxAmount = round($total - $subtotal, 2);
                } else {
                    $subtotal = round($rawAmount, 2);
                    $taxAmount = round($subtotal * ($taxRate / 100), 2);
                    $total = round($subtotal + $taxAmount, 2);
                }
            } else {
                $subtotal = round($rawAmount, 2);
                $taxAmount = 0.00;
                $total = $subtotal;
            }

            $createdOrder = Order::create([
                'order_number' => $orderNumber,
                'numbering_range_id' => $orderNumberId,
                'customer_id' => $customer->id,
                'status' => 'pending',
                'stock_deducted' => false,
                'subtotal' => $subtotal,
                'discount_amount' => 0.00,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'ordered_at' => now(),
            ]);

            foreach ($preparedItems as $row) {
                /** @var Product $product */
                $product = $row['product'];
                $qty = $row['quantity'];

                OrderItem::create([
                    'order_id' => $createdOrder->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->internal_code,
                    'unit_price' => $row['unit_price'],
                    'quantity' => $qty,
                    'line_subtotal' => $row['line_subtotal'],
                ]);
            }

            $cart->items()->delete();

            return $createdOrder;
        });

        return redirect()
            ->route('store.orders.index')
            ->with('success', "Pedido {$order->order_number} enviado correctamente.");
    }
}