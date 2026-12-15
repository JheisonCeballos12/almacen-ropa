<?php

namespace App\Http\Middleware;

use App\Models\Cart;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $admin = $request->user('web');
        $customer = $request->user('customer');

        $cartCount = 0;
        if ($customer) {
            $cartCount = (int) Cart::query()
                ->where('customer_id', $customer->id)
                ->withSum('items', 'quantity')
                ->value('items_sum_quantity') ?? 0;
        }

        return [
            ...parent::share($request),
            'auth' => [
                'admin' => $admin ? [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role?->slug ?? 'admin',
                ] : null,
                'customer' => $customer ? [
                    'id' => $customer->id,
                    'full_name' => $customer->full_name,
                    'email' => $customer->email,
                    'document_type' => $customer->document_type,
                    'document_number' => $customer->document_number,
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                    'city' => $customer->city,
                ] : null,
            ],
            'cartCount' => $cartCount,
            'storeSetting' => fn () => StoreSetting::current(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}