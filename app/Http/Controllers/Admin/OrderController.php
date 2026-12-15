<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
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
        $search = trim((string) $request->query('search', ''));

        $orders = Order::query()
            ->with(['customer:id,full_name,document_type,document_number,phone,city,address', 'items.product:id,name,stock,internal_code'])
            ->whereIn('status', ['pending', 'preparing'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('document_number', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('ordered_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => ['search' => $search],
        ]);
    }

    public function updateItems(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === 'invoiced') {
            throw ValidationException::withMessages([
                'order' => 'Un pedido ya facturado no se puede modificar.',
            ]);
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:order_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($order, $data) {
            $rawAmount = 0.0;

            foreach ($data['items'] as $row) {
                $item = OrderItem::query()
                    ->where('order_id', $order->id)
                    ->findOrFail($row['id']);

                $qty = (int) $row['quantity'];
                $lineSubtotal = round((float) $item->unit_price * $qty, 2);
                $rawAmount = round($rawAmount + $lineSubtotal, 2);

                $item->update([
                    'quantity' => $qty,
                    'line_subtotal' => $lineSubtotal,
                ]);
            }

            $setting = StoreSetting::current();
            $taxRate = (float) ($setting->tax_rate ?? 0);
            $taxIncluded = (bool) ($setting->tax_included ?? false);

            if ($taxRate > 0) {
                if ($taxIncluded) {
                    $total = $rawAmount;
                    $subtotal = round($total / (1 + ($taxRate / 100)), 2);
                    $taxAmount = round($total - $subtotal, 2);
                } else {
                    $subtotal = $rawAmount;
                    $taxAmount = round($subtotal * ($taxRate / 100), 2);
                    $total = round($subtotal + $taxAmount, 2);
                }
            } else {
                $subtotal = $rawAmount;
                $taxAmount = 0.00;
                $total = $subtotal;
            }

            $order->update([
                'status' => 'preparing',
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $data['notes'] ?? $order->notes,
            ]);
        });

        return back()->with('success', "Cantidades del pedido {$order->order_number} actualizadas en alistamiento.");
    }

    public function markReady(Order $order): RedirectResponse
    {
        if ($order->status === 'invoiced') {
            return back()->with('error', 'Este pedido ya fue facturado.');
        }

        $order->update(['status' => 'ready']);

        return back()->with('success', "Pedido {$order->order_number} alistado y enviado al Panel POS para facturación.");
    }

    public function destroy(Order $order): RedirectResponse
    {
        if ($order->status === 'invoiced' || $order->invoice()->exists()) {
            return back()->with('error', 'No se puede eliminar un pedido que ya tiene factura emitida.');
        }

        $number = $order->order_number;
        $order->delete();

        return back()->with('success', "Pedido {$number} eliminado correctamente.");
    }
}