<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSecretKey
{
    // Revisa la llave antes de permitir el acceso a la ruta.
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = (string) config('pet.api_key', '');
        $providedKey = $request->header('LLAVE');

        if (
            $configuredKey === ''
            || ! is_string($providedKey)
            || $providedKey === ''
            || ! hash_equals($configuredKey, $providedKey)
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Acceso denegado. Llave incorrecta.',
            ], 401);
        }

        // La llave es correcta: continúa hacia el controlador.
        return $next($request);
    }
}
