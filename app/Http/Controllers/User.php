<?php

namespace App\Http\Controllers;

use App\Models\Session;
use App\Services\JWTService;
use App\Services\WebHookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel; 

class User extends Controller
{
    private function getGeolocation($ipAddress) {
        try{
            // Peticion http 
            $response = Http::timeout(5)->get("https://api.ipquery.io/{$ipAddress}");

            if($response->successful()) {
                $data = $response->json();
                return [
                    'country' => $data['location']['country'] ?? null,
                    'city' => $data['location']['city'] ?? null,
                    'latitude' => $data['location']['latitude'] ?? null,
                    'longitude' => $data['location']['longitude'] ?? null,
                ];
            }

        }catch(\Exception $e){
            // Guardar el log.
            Log::warning('Error al obtener la geolocalizacion: ' . $e->getMessage());
        }  
        
        // Si no se pudo obtener la geolocalizacion
        return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null,
        ];
    }

    public function register(Request $request) {
        // Reglas de validacion
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role'=>'sometimes|in:manager,user'
        ]);

        // Si alguna validacion falla.
        if($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ], 422); // 422 Unprocessable Entity
        }

        try{
            // Crear el usuario
            $user = UserModel::create([
                'name' => $request->name,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role ?? 'user',
                'is_active' => true,
                'login_attempts' => 0,
            ]);

             // ENVIAR WEBHOOK
            $webHookService = new WebHookService();
            $webHookService->sendWelcomeEmail([
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $request->name,
                    'lastname' => $request->lastname,
                    'email' => $request->email
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'User created successfully',
                'data' => $user
            ], 201); // 201 Created
        } catch(\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500); // Internal Server Error
        }
    }

    public function login(Request $request, JWTService $jwtService) {
        // VALIDAR DATOS DE ENTRADA
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:100',
            'password' => 'required|string|min:8',
            'ip_public' => 'required|ip' // Validar que sea una IP valida
        ]);

        if($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'errors' => $validator->errors()
            ], 422); // 422 Unprocessable Entity
        }

        try {
            // Buscar el usuario por Email
            $user = UserModel::where('email', $request->email)->first();

            if(!$user) {
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'Invalid credentials'
                ], 401); // 401 Unauthorized
            }

            // Verificar si el usuario esta activo
            if(!$user->is_active) {
                return response()->json([
                    'status' => 'user_not_active',
                    'message' => 'Account is inactive. Please contact support.'
                ], 401); // 401 Unauthorized
            }

            // Verificar si la cuenta esta bloqueada por intentos fallidos
            if($user->login_attempts >= 5) {
                return response()->json([
                    'status' => 'account_locked',
                    'message' => 'Account locked due to multiple failed login attempts. Please try again later.'
                ], 401); // 401 Unauthorized
            }

            // Verificar la contraseña
            if(!Hash::check($request->password, $user->password)) {
                // Incrementar los intentos fallidos
                $user->increment('login_attempts');
                return response()->json([
                    'status' => 'invalid_credentials',
                    'message' => 'Invalid credentials',
                    'attemps_remaining' => max(0, 5 - $user->login_attempts) // Intentos restantes
                ], 401); // 401 Unauthorized
            }

            // RESETEAR INTENTOS DE INICIO SE SESION
            $user->login_attempts = 0;
            $user->last_login = now();
            $user->save(); // Guardar los cambios en la BD

            /** REGISTRAR SESSION CON LOCALIZACION */
            $ipAddress = $request->ip_public;
            // Obtener la geolocalizacion 
            $geoData = $this->getGeolocation($ipAddress);

            /* REGISTRAR EN LA BD (tabla sessions) */
            Session::create(attributes: [
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'country' => $geoData['country'],
                'city' => $geoData['city'],
                'latitude' => $geoData['latitude'],
                'longitude' => $geoData['longitude'],
            ]);

            // GENERAR TOKENS JWT
            $tokenPayload = [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ];

            $tokens = $jwtService->generateTokenPair($tokenPayload);

            // ENVIAR WEBHOOK DE LOGIN SESSION
            $webHookService = new WebHookService();
            $webHookService->sendLoginSession([
                'user' => [
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                ],
                'geolocation' => [
                    'country' => $geoData['country'] ?? 'Unknown',
                    'city' => $geoData['city'] ?? 'Unknown',
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => $tokens
            ], 200); // 200 OK

        } catch(\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500); // 500 Internal Server Error
        }
    }

    public function getUserById(Request $request, $id) {
        try {
            // Buscar el usuario por ID
            $user = UserModel::with('sessions')->find($id);

            // Verificamos si existe el usuario
            if(!$user) {
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404); // 404 Not Found
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'login_attempts' => $user->login_attempts,
                    'last_login' => $user->last_login,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                    //'sessions' => $user->sessions // Agregamos las sesiones del usuario
                    //Mapear la respuesta
                    'sessions' => $user->sessions->map(function($session) {
                        return [
                            'id' => $session->id,
                            'ip_address' => $session->ip_address,
                            'country' => $session->country,
                            'city' => $session->city,
                            'latitude' => $session->latitude,
                            'longitude' => $session->longitude,
                            /* 'created_at' => $session->created_at,
                            'updated_at' => $session->updated_at, */
                        ];
                    })
                ]
            ], 200); // 200 OK

        } catch(\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500); // 500 Internal Server Error
        }
    }

    public function update(Request $request, $id) {
        // Validaciones
        $rules = [
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => "required|email|max:100|unique:users,email,{$id}",
        ];

        // Solo usuario tipo manager pueden cambiar active y rol
        $authRole = $request->input('auth_role');
        if($authRole === 'manager') {
            $rules['role'] = 'sometimes|in:manager,user';
            $rules['is_active'] = 'sometimes|boolean';
        }

        $validator = Validator::make($request->all(), $rules);
        if($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = UserModel::find($id);
            if(!$user) {
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404);
            }

            // si no es de tipo manager, solo puede actualizar su propio usuario
            $authId = $request->input('auth_user_id');
            if(($authRole !== 'manager') && ($authId !== $user->id)) {
                return response()->json([
                    'status' => 'forbidden',
                    'message' => 'You do not have permission to update this user'
                ], 403);
            }

            // Actualizar usuario
            $user->name = $request->input('name');
            $user->lastname = $request->input('lastname');
            $user->email = $request->input('email');

            if($authRole === 'manager') {
                if($request->has('role')) {
                    $user->role = $request->input('role');
                }
                if($request->has('is_active')) {
                    $user->is_active = (bool) $request->input('is_active');
                }
            }

            // Guardar
            $user->save();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'last_login' => $user->last_login,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ]
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function findAll(Request $request) {
        try {
            $limit = $request->query('limit', 10);
                   
            $users = UserModel::select('id','name','lastname','email','role','is_active','last_login','created_at')
                ->with('sessions:id,user_id,ip_address,country,city')
                ->paginate($limit);

            return response()->json([
                'status' => 'success',
                'users' => $users
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function delete(Request $request, $id) {
        try {
            $user = UserModel::find($id);

            if(!$user) {
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404);
            }

            // Validar que el usuario autenticado no se elimine el mismo
            $authId = $request->input('auth_user_id');
            if($authId && $authId === $user->id) {
                return response()->json([
                    'status' => 'error_delete_user',
                    'message' => 'You cannot delete your own account'
                ], 403);
            }

            // Usar soft delete
            $user->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'User deleted successfully'
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // usuarios registrados por dia, semana y mes
    public function stadistic()
    {
        $stadistics = [
            'por_dia' => UserModel::select(DB::raw('DATE(created_at) as fecha'), DB::raw('COUNT(*) as total'))
                ->groupBy('fecha')
                ->orderBy('fecha', 'desc')
                ->get(),

            'por_semana' => UserModel::select(DB::raw('YEARWEEK(created_at) as semana'), DB::raw('COUNT(*) as total'))
                ->groupBy('semana')
                ->orderBy('semana', 'desc')
                ->get(),

            'por_mes' => UserModel::select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as mes'), DB::raw('COUNT(*) as total'))
                ->groupBy('mes')
                ->orderBy('mes', 'desc')
                ->get(),
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'User registration stadistics',
            'stadistics' => $stadistics
        ], 200);
    }
}
