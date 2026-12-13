<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleIsEnabled
{
    /**
     * Verifica en cada petición que todos los módulos indicados estén activos
     * en la configuración de la empresa; de lo contrario responde con 404.
     */
    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        abort_if($modules === [], 404);

        foreach ($modules as $module) {
            abort_unless(Company::isModuleActive($module), 404);
        }

        return $next($request);
    }
}
