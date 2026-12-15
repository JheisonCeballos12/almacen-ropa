<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Models\Cart;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('document_number', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => Customer::count(),
            'active' => Customer::where('is_active', true)->count(),
            'inactive' => Customer::where('is_active', false)->count(),
        ];

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $customers,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $customer = DB::transaction(function () use ($data) {
            $created = Customer::create([
                'full_name' => $data['full_name'],
                'document_type' => $data['document_type'],
                'document_number' => $data['document_number'],
                'username' => $data['username'] !== '' ? $data['username'] : null,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            Cart::firstOrCreate(['customer_id' => $created->id]);

            return $created;
        });

        return back()->with('success', "Cliente {$customer->full_name} creado correctamente.");
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $data = $request->validated();

        $payload = [
            'full_name' => $data['full_name'],
            'document_type' => $data['document_type'],
            'document_number' => $data['document_number'],
            'username' => $data['username'] !== '' ? $data['username'] : null,
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'city' => $data['city'],
            'is_active' => (bool) ($data['is_active'] ?? $customer->is_active),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $customer->update($payload);

        return back()->with('success', "Datos de {$customer->full_name} actualizados correctamente.");
    }

    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $customer->update([
            'is_active' => ! $customer->is_active,
        ]);

        $stateLabel = $customer->is_active ? 'activado' : 'desactivado';

        return back()->with('success', "Cliente {$customer->full_name} {$stateLabel}.");
    }
}