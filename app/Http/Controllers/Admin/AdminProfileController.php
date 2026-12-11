<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminPasswordRequest;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AdminProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $admin = User::with('role')->findOrFail($request->user('web')->id);

        return Inertia::render('Admin/Profile/Edit', [
            'adminUser' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'is_active' => (bool) $admin->is_active,
                'role_name' => $admin->role?->name ?? 'Administrador',
                'role_slug' => $admin->role?->slug ?? 'admin',
                'created_at' => $admin->created_at?->format('Y-m-d H:i'),
            ],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(UpdateAdminProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $admin = User::lockForUpdate()->findOrFail($request->user('web')->id);
            $emailChanged = $admin->email !== $validated['email'];

            $admin->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'email_verified_at' => $emailChanged ? null : $admin->email_verified_at,
            ]);
        });

        return back()->with('success', 'Datos del administrador actualizados correctamente.');
    }

    public function updatePassword(UpdateAdminPasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $admin = User::lockForUpdate()->findOrFail($request->user('web')->id);

            $admin->update([
                'password' => Hash::make($validated['password']),
            ]);
        });

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }
}