<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\RegisterCustomerRequest;
use App\Http\Requests\Store\UpdateCustomerProfileRequest;
use App\Models\Cart;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CustomerAuthController extends Controller
{
    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('store.profile');
        }

        return Inertia::render('Store/Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $customer = Customer::where('email', $credentials['email'])->first();

        if (! $customer || ! $customer->is_active) {
            throw ValidationException::withMessages([
                'email' => 'La cuenta no existe o se encuentra inactiva.',
            ]);
        }

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales de cliente no son válidas.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', '¡Bienvenido a la tienda!');
    }

    public function showRegister(): Response|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('store.profile');
        }

        return Inertia::render('Store/Auth/Register');
    }

    public function register(RegisterCustomerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $customer = DB::transaction(function () use ($validated) {
            $created = Customer::create([
                'full_name' => $validated['full_name'],
                'document_type' => strtoupper($validated['document_type']),
                'document_number' => $validated['document_number'],
                'username' => $validated['username'] ?: null,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'is_active' => true,
            ]);

            Cart::firstOrCreate(['customer_id' => $created->id]);

            return $created;
        });

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Cuenta creada correctamente. Ya puedes agregar prendas a tu carrito.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Has cerrado sesión.');
    }

    public function profile(Request $request): Response
    {
        return Inertia::render('Store/Auth/Profile', [
            'customer' => $request->user('customer'),
        ]);
    }

    public function updateProfile(UpdateCustomerProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user('customer')->update([
            'full_name' => $validated['full_name'],
            'document_type' => strtoupper($validated['document_type']),
            'document_number' => $validated['document_number'],
            'username' => $validated['username'] ?: null,
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'city' => $validated['city'],
        ]);

        return back()->with('success', 'Tus datos de cliente fueron actualizados.');
    }
}