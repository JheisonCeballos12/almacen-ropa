<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStoreSettingRequest;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StoreSettingController extends Controller
{
    public function edit(): Response
    {
        $setting = StoreSetting::current();

        return Inertia::render('Admin/Settings/Edit', [
            'setting' => $setting,
        ]);
    }

    public function update(UpdateStoreSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $setting = StoreSetting::lockForUpdate()->find(1) ?? StoreSetting::current();

            $logoPath = $setting->logo_path;

            if ($request->boolean('remove_logo') && $logoPath) {
                Storage::disk('public')->delete($logoPath);
                $logoPath = null;
            }

            if ($request->hasFile('logo')) {
                if ($logoPath) {
                    Storage::disk('public')->delete($logoPath);
                }

                $logoPath = $request->file('logo')->store('store', 'public');
            }

            $setting->update([
                'trade_name' => $validated['trade_name'],
                'legal_name' => $validated['legal_name'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'logo_path' => $logoPath,
                'currency_code' => strtoupper($validated['currency_code']),
                'currency_symbol' => $validated['currency_symbol'],
                'tax_name' => $validated['tax_name'],
                'tax_rate' => $validated['tax_rate'],
                'tax_included' => (bool) $validated['tax_included'],
                'invoice_footer' => $validated['invoice_footer'] ?? null,
                'electronic_invoicing_ready' => (bool) $validated['electronic_invoicing_ready'],
                'electronic_invoicing_provider' => $validated['electronic_invoicing_provider'] ?? null,
            ]);
        });

        return back()->with('success', 'Configuración del almacén guardada correctamente.');
    }
}