<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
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
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $orders = Order::query()
            ->with([
                'customer:id,full_name,document_type,document_number,email,phone,city',
                'invoice:id,order_id,invoice_number,status',
            ])
            ->withCount('items')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('document_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('ordered_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load(['customer', 'items.product', 'invoice']);

        return Inertia::render('Admin/Orders/Show', [
            'order' => $order,
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $newStatus = $request->validated()['status'];

        DB::transaction(function () use ($request, $order, $newStatus) {
            $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            $previousStatus = $lockedOrder->status;

            if ($previousStatus === $newStatus) {
                return;
            }

            // Si pasa a cancelado y tenía stock descontado, devolver existencias
            if ($newStatus === 'cancelled' && $lockedOrder->stock_deducted) {
                foreach ($lockedOrder->items as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    $prevStock = (int) $product->stock;
                    $qty = (int) $item->quantity;
                    $newStock = $prevStock + $qty;

                    $product->update(['stock' => $newStock]);

                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $request->user('web')->id,
                        'customer_id' => $lockedOrder->customer_id,
                        'movement_type' => 'order_cancel_in',
                        'quantity_change' => $qty,
                        'previous_stock' => $prevStock,
                        'new_stock' => $newStock,
                        'reference_type' => Order::class,
                        'reference_id' => $lockedOrder->id,
                        'reason' => "Cancelación de pedido {$lockedOrder->order_number}",
                    ]);
                }

                $lockedOrder->stock_deducted = false;
            }

            // Si estaba cancelado y se reactiva a un estado operativo sin stock descontado, descontar de nuevo
            if ($previousStatus === 'cancelled' && $newStatus !== 'cancelled' && ! $lockedOrder->stock_deducted) {
                foreach ($lockedOrder->items as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    $prevStock = (int) $product->stock;
                    $qty = (int) $item->quantity;

                    if ($qty > $prevStock) {
                        throw ValidationException::withMessages([
                            'status' => "Stock insuficiente para reactivar el pedido en \"{$product->name}\" (disponible: {$prevStock}).",
                        ]);
                    }

                    $newStock = $prevStock - $qty;
                    $product->update(['stock' => $newStock]);

                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $request->user('web')->id,
                        'customer_id' => $lockedOrder->customer_id,
                        'movement_type' => 'order_out',
                        'quantity_change' => -$qty,
                        'previous_stock' => $prevStock,
                        'new_stock' => $newStock,
                        'reference_type' => Order::class,
                        'reference_id' => $lockedOrder->id,
                        'reason' => "Reactivación de pedido {$lockedOrder->order_number}",
                    ]);
                }

                $lockedOrder->stock_deducted = true;
            }

            $lockedOrder->status = $newStatus;
            $lockedOrder->save();
        });

        return back()->with('success', "Estado del pedido {$order->order_number} actualizado.");
    }
}