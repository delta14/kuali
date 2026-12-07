<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessRole
{
    /**
     * Restringe una ruta a ciertos roles del negocio actual (admin, mesero,
     * cocina). Los súper admin siempre pasan, incluso sin estar
     * impersonando un negocio.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($user->is_super_admin) {
            return $next($request);
        }

        $businessId = app()->bound('currentBusinessId') ? app('currentBusinessId') : null;

        if (! $businessId || ! $user->isActiveInBusiness($businessId)) {
            abort(403, 'No tienes acceso a esta sección.');
        }

        $roleName = $user->roleNameInBusiness($businessId);

        if (! in_array($roleName, $roles, true)) {
            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}
