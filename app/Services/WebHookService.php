<?php 

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WebHookService
{
    // Service methods go here

    // URL Test
    //private const WELCOME_EMAIL_WEBHOOK = 'https://damvaz.app.n8n.cloud/webhook-test/laravel-mailing';
    
    // URL Production
    private const WELCOME_EMAIL_WEBHOOK = 'https://damvaz.app.n8n.cloud/webhook/laravel-mailing';


    /*
    public function sendWelcomeEmail(array $userData):bool {
        try{
            $payload = [
                'name' => $userData['name'],
                'lastname' => $userData['lastname'],
                'email' => $userData['email']
            ];
            
            // self se usa cuando tenemos un valor estatico.
            // Parecido al this pero this es para propiedades dinamicas.
            // Trea timeout: para cancelar la peticion cuando se tarde mas de 10 segundos.
            // withHeaders para enviar encabezados.
            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if($response->successful()){
                return true;
            }
            return false;
        }catch(\Exception $e){
            // Manejo de errores
            return false;
        }
    }
    */

        public function sendWelcomeEmail(array $userData):bool {
        try{
            $payload = [
                'type' => 'welcome_new_user',
                'user' => [
                   'name' => $userData['user']['name'],
                   'lastname' => $userData['user']['lastname'],
                   'email' => $userData['user']['email'],
                ]
            ];
            
            // self se usa cuando tenemos un valor estatico.
            // Parecido al this pero this es para propiedades dinamicas.
            // Trea timeout: para cancelar la peticion cuando se tarde mas de 10 segundos.
            // withHeaders para enviar encabezados.
            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
                'API-KEY' => 'cualquiercosaxd'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if($response->successful()){
                return true;
            }
            return false;
        }catch(\Exception $e){
            // Manejo de errores
            return false;
        }
    }

    public function sendLoginSession(array $sessionData):bool {
        try{
            // Hacemos lo mismo, solo que modificamos
            // La estructura del json.
            $payload = [
               'type' => 'login_session',
               'user' => [
                   'name' => $sessionData['user']['name'],
                   'lastname' => $sessionData['user']['lastname'],
                   'email' => $sessionData['user']['email'],
               ],
               'geolocation' => [
                    'country' => $sessionData['geolocation']['country'] ?? 'Unknown',
                    'city' => $sessionData['geolocation']['city'] ?? 'Unknown',
               ]
            ];

            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
                'API-KEY' => 'cualquiercosaxd'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if($response->successful()){
                return true;
            }
            return false;
        }catch(\Exception $e){
            return false;
        }
    } 


}