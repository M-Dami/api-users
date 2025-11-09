<?php

namespace App\Services;

use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTService {
    // Metodos para generar y validar tokens JWT

    // Firma para validar si el jwt es autentico o no
    private string $secretKey;

    // Firma para refrescar el token
    // Vamos a generar 2 tokens, uno para autenticacion
    // y otro para refrescar el token de autenticacion
    private string $refreshSecretKey;

    // Algoritmo de firma
    private string $algorithm = 'HS256';


    // Constructor para darle valor a cada uno
    // de los atributos.
    public function __construct() {
        // Obtener la llave secreta del archivo .env
        // config('app.key') obtiene el valor de APP_KEY
        // Laravel por defecto trae una llave encriptada
        // en el archivo .env que se llama APP_KEY
        $this->secretKey = config('app.key');

        // La misma llave secreta pero le concateno _refresh
        $this->refreshSecretKey = config('app.key') . '_refresh';
    }


    // METODO PARA GENERAR access_token
    // $expiresIn es en milisegundos.
    public function generateAccessToken(array $payload, int $expiresIn = 300): string {
        // Tiempo actual en segundos
        // En el estandar JWT, tiene la propiedad
        // issuedAt (iat)
        // que es el tiempo en que se genero el token
        $issuedAt = time();
        // Tiempo de expiracion
        // Todo token debe tener una fecha de expiracion
        // una vez vence nunca en la vida vuelve 
        // a ser funcional.
        $expire = $issuedAt + $expiresIn;

        // Payload del token
        // Unir 2 arreglos
        // El payload que me pasan por parametro
        // y las propiedades iat, exp y type
        // type es el tipo de token que estoy generando
        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt, // Issued At
            'exp' => $expire,   // Expiration Time
            'type' => 'access_token'  // Tipo de token
        ]);

       
        /* return response()->json([
            'status' => 'success',
            'message' => 'Login successful',
         ], 200); // 200 OK */    

        // Generar el token
        // importar JWT de Firebase
        // encode recibe 3 parametros obligatorios
        // 1. El payload del token
        // 2. La llave secreta
        // 3. El algoritmo de firma
        return JWT::encode($tokenPayload, $this->secretKey, $this->algorithm);
    }

    /* GENERAR REFRESH TOKEN */
    public function generateRefreshToken(array $payload, int $expiresIn = 604800): string {
        // Tiempo actual en segundos
        $issuedAt = time();
        // Tiempo de expiracion
        // El token expira en 7 dias (604800 segundos)
        $expire = $issuedAt + $expiresIn;

        // Payload del refresh token
        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt, // Issued At
            'exp' => $expire,   // Expiration Time
            'type' => 'refresh_token'  // Tipo de token
        ]);

        // Generar el token
        return JWT::encode($tokenPayload, $this->refreshSecretKey, $this->algorithm);
    }

    /* GENERATE AMBOS TIPOS DE TOKEN */
    public function generateTokenPair(array $payload): array {
        return [
            'access_token' => $this->generateAccessToken($payload),
            'refresh_token' => $this->generateRefreshToken($payload),
        ];
    }

    public function decodeToken(string $token) {
        try {
            // Decodificar el token
            // Importamos Key de Firebase\JWT
            return JWT::decode($token, new Key($this->secretKey, $this->algorithm));

        } catch (\Exception $e) {
            // Si hay un error (token invalido, expirado, etc.)
            throw new Exception('Invalid or expired access token'. $e->getMessage());
        }
    }

    public function decodeRefreshToken(string $token) {
        try {
            // Decodificar el refresh token
            return JWT::decode($token, new Key($this->refreshSecretKey, $this->algorithm));

        } catch (Exception $e) {
            // Si hay un error (token invalido, expirado, etc.)
            throw new Exception('Invalid or expired refresh token'. $e->getMessage());
        }
    }
}