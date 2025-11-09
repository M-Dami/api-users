<?php

namespace App\Http\Middleware;

use App\Services\JWTService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    // Instancia de la clase jswService.
    // 
    protected $jwtService;

    public function __construct(JWTService $jwtService) {
        // Crear la instancia de JWTService
        $this->jwtService = $jwtService; // Asiganmos el objeto
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Obtener el token del header Authorization
        $authHeader = $request->header('Authorization');

        // Si no viene y si no comienza con la palabra Bearer
        if(!$authHeader || !str_starts_with($authHeader, 'Bearer ')){
            return response()->json([
                'status' => 'not_authenticated',
                'message' => 'Missing or invalid Authorization header.'
            ], 401); // 401 Unauthorized
        }

        // Extaer el token (Remover Bearer del inicio)
        $token = substr($authHeader, strlen('Bearer '));

        try{
            // Decodificar y validar el access token
            $decoded = $this->jwtService->decodeToken($token);

            // Verificar que sea un token de acceso
            if($decoded->type !== 'access_token'){
                return response()->json([
                    'status' => 'unauthorized',
                    'message' => 'Invalid token type'
                ], 401); // 401 Unauthorized
            }

            // Agregar los datos del usuario al request
            $request->merge([
                'auth_user_id' => $decoded->user_id,
                'auth_email' => $decoded->email,
                'auth_role' => $decoded->role
            ]);

            return $next($request);
        } 
        catch(\Exception $e){
            return response()->json([
                'status' => 'unauthorized',
                'message' => 'Invalid or expired token.' . $e->getMessage()
            ], 401); // 401 Unauthorized
        }


    }
}
