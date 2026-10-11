<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! $request->user()->is_active) {
            auth()->logout();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.']);
        }

        $userRole = $request->user()->role->value;
        $effectiveRoles = $roles;
        if (in_array('qc', $roles, true)) {
            $effectiveRoles[] = 'staff';
        }
        if (in_array('staff', $roles, true)) {
            $effectiveRoles[] = 'qc';
        }

        if (! empty($effectiveRoles) && ! in_array($userRole, $effectiveRoles, true)) {
            abort(403, 'Akses Ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
