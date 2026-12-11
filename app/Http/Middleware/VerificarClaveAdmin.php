<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarClaveAdmin
{
    /**
     * Rechaza la petición si no trae la contraseña de administración correcta
     * (campo "admin_password"). Si ADMIN_PASSWORD no está configurada, rechaza todo.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $esperada = (string) config('app.admin_password');
        $recibida = (string) $request->input('admin_password', '');

        if ($esperada === '' || !hash_equals($esperada, $recibida)) {
            return response()->json([
                'success' => false,
                'status' => 'Contraseña incorrecta.',
            ], 403);
        }

        return $next($request);
    }
}
