<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces strict, authoritative Owner-only access for the entire Payroll module.
 * Always refreshes the authenticated user from the database so revoked roles or
 * deactivated accounts are denied immediately on the very next request.
 */
class EnsurePayrollOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            abort(403, 'Akses ditolak: Autentikasi diperlukan.');
        }

        $user->refresh();

        if (!$user->isOwner() || !$user->isActive()) {
            abort(403, 'Akses ditolak: Modul Payroll hanya dapat diakses oleh Owner.');
        }

        return $next($request);
    }
}
