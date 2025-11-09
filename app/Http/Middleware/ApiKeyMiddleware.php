<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //FORZAR QUE TODAS LAS PETICIONES ESPEREN Y RETORNEN UN JSON
        $request->headers->set('Accept', 'application/json');

        $apiKey = $request->header('X-API-Key');

        $validApiKey = config('app.api_key');

        // Comprobacion
        if(!$apiKey || $apiKey !== $validApiKey) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid or missing API key'
            ], 401); // Unauthorized
        }

        // Next, la peticion puede continuar.
        return $next($request);
    }
}
