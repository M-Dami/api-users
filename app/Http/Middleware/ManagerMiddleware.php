<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Verificar que el usuario este autenticado
        // Si el jwt no trae la propiedad role
        if(!$request->has('auth_role')){
            return response()->json([
                'success' =>false,
                'message' => 'Unauthorized. Autentication required.'
            ], 401); // 401: Unauthorized
        }

        // Verificar que el usuatio tenga el rol de manager
        if($request->input('auth_role') !== 'manager'){
            return response()->json([
                'success' =>false,
                'message' => 'Forbidden. Manager role required.'
            ], 403); // 403: Forbidden
        }

        return $next($request);
    }
}
