<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo deja pasar peticiones de la app móvil de tickets: deben traer el header
 * X-App-Key igual a TICKET_APP_KEY del .env. Sin clave configurada, rechaza todo.
 */
class VerificarClaveApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $clave = (string) config('services.ticket_app.key');

        if ($clave === '' || !hash_equals($clave, (string) $request->header('X-App-Key'))) {
            return response()->json(['success' => 0, 'mensaje' => 'No autorizado'], 401);
        }

        return $next($request);
    }
}
