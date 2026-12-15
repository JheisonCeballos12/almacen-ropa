<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\NumberingRange;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SalesController extends Controller
{
    public function pos(): Response
    {
        $readyOrders = Order::query()
            ->with(['customer:id,full_name,document_type,document_number,phone,address,city', 'items.product:id,name,internal_code,sale_price,stock'])
            ->where('status', 'ready')
            ->whereDoesntHave('invoice')
            ->latest('updated_at')
            ->get();

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'document_type', 'document_number', 'phone', 'address', 'city', 'email']);

        $products = Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'internal_code', 'sale_price', 'stock', 'size', 'color']);

        return Inertia::render('Admin/Sales/Pos', [
            'readyOrders' => $readyOrders,
            'customers' => $customers,
            'products' => $products,
            'storeSetting' => StoreSetting::current(),
        ]);
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'payment_method' => ['required', 'string', 'in:cash,transfer,card,other'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $invoice = DB::transaction(function () use ($request, $data) {
            $order = null;
            if (! empty($data['order_id'])) {
                $order = Order::query()->with('invoice')->lockForUpdate()->findOrFail($data['order_id']);
                if ($order->status === 'invoiced' || $order->invoice) {
                    throw ValidationException::withMessages([
                        'order_id' => "El pedido {$order->order_number} ya fue facturado.",
                    ]);
                }
            }

            $customer = Customer::findOrFail($data['customer_id']);
            $adminUser = $request->user('web');

            $prepared = [];
            $rawAmount = 0.0;

            foreach ($data['items'] as $row) {
                $product = Product::query()->lockForUpdate()->findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];

                if ($qty > (int) $product->stock) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente para {$product->name} (disponible: {$product->stock}, solicitado: {$qty}).",
                    ]);
                }

                $unitPrice = round((float) $product->sale_price, 2);
                $lineSubtotal = round($unitPrice * $qty, 2);
                $rawAmount = round($rawAmount + $lineSubtotal, 2);

                $prepared[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            $range = NumberingRange::query()
                ->where('document_type', 'invoice')
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $rangeId = null;
            if ($range) {
                $nextNumber = (int) $range->current_number > 0
                    ? (int) $range->current_number + 1
                    : (int) $range->start_number;

                if ($nextNumber > (int) $range->end_number) {
                    throw ValidationException::withMessages([
                        'items' => 'El rango de numeración de facturas ha alcanzado su límite.',
                    ]);
                }

                $range->update(['current_number' => $nextNumber]);
                $rangeId = $range->id;
                $invoiceNumber = $range->prefix.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
            } else {
                $invoiceNumber = 'FV-'.now()->format('YmdHis');
            }

            $setting = StoreSetting::current();
            $taxRate = round((float) ($setting->tax_rate ?? 0), 2);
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

            $createdInvoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'numbering_range_id' => $rangeId,
                'order_id' => $order?->id,
                'customer_id' => $customer->id,
                'created_by' => $adminUser?->id,
                'source_type' => $order ? 'order' : 'pos',
                'status' => 'issued',
                'customer_name' => $customer->full_name,
                'customer_document' => "{$customer->document_type} {$customer->document_number}",
                'customer_address' => $customer->address,
                'customer_phone' => $customer->phone,
                'customer_email' => $customer->email,
                'subtotal' => $subtotal,
                'discount_amount' => 0.00,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'issued_at' => now(),
            ]);

            foreach ($prepared as $row) {
                /** @var Product $product */
                $product = $row['product'];
                $qty = $row['quantity'];

                InvoiceItem::create([
                    'invoice_id' => $createdInvoice->id,
                    'product_id' => $product->id,
                    'product_code' => $product->internal_code,
                    'product_name' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => $row['unit_price'],
                    'discount_amount' => 0.00,
                    'line_subtotal' => $row['line_subtotal'],
                ]);

                // Descuento real de inventario al facturar
                $prevStock = (int) $product->stock;
                $newStock = $prevStock - $qty;
                $product->update(['stock' => $newStock]);

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $adminUser?->id,
                    'customer_id' => $customer->id,
                    'movement_type' => $order ? 'order_sale' : 'pos_sale',
                    'quantity_change' => -$qty,
                    'previous_stock' => $prevStock,
                    'new_stock' => $newStock,
                    'reference_type' => 'invoice',
                    'reference_id' => $createdInvoice->id,
                    'reason' => "Factura {$createdInvoice->invoice_number}",
                ]);
            }

            Payment::create([
                'invoice_id' => $createdInvoice->id,
                'payment_method' => $data['payment_method'],
                'amount' => $total,
                'reference' => $data['payment_reference'] ?? null,
                'paid_at' => now(),
            ]);

            if ($order) {
                $order->update([
                    'status' => 'invoiced',
                    'stock_deducted' => true,
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total' => $total,
                ]);
            }

            return $createdInvoice;
        });

        return redirect()
            ->route('admin.sales.invoices')
            ->with('success', "Factura {$invoice->invoice_number} emitida y stock descontado correctamente.");
    }

    public function invoices(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $customerId = $request->query('customer_id', '');

        $customers = Customer::query()
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'document_type', 'document_number']);

        $invoices = Invoice::query()
            ->with(['items', 'payments', 'order:id,order_number'])
            ->when($customerId !== '' && $customerId !== null, fn ($q) => $q->where('customer_id', (int) $customerId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_document', 'like', "%{$search}%");
                });
            })
            ->latest('issued_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Admin/Sales/Invoices', [
            'invoices' => $invoices,
            'customers' => $customers,
            'stats' => [
                'count' => Invoice::where('status', 'issued')->count(),
                'total' => (float) Invoice::where('status', 'issued')->sum('total'),
            ],
            'filters' => [
                'search' => $search,
                'customer_id' => $customerId ? (string) $customerId : '',
            ],
        ]);
    }
}