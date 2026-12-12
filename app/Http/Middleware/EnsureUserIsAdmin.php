<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('web')->user();

        if (! $admin) {
            return redirect()->route('admin.login');
        }

        if (! $admin->isAdmin()) {
            abort(403, 'Acceso denegado: tu cuenta no tiene permisos de administrador.');
        }

        return $next($request);
    }
}