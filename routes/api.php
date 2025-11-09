<?php

use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function () {
    
    Route::prefix('v1/user')->group(function () {
        // Nuevo usuario
        Route::post('/signin', [User::class, 'register']);

        // Login de usuario
        Route::post('/login', [User::class, 'login']);

        Route::middleware('jwt.auth')->group(function () {
            // Listar usuarios (paginado)
            Route::get('/', [User::class, 'findAll']);

            // Estadisticas de usuarios
            Route::get('stadistic', [User::class, 'stadistic'])->middleware('manager');

            // Obtener usuario por ID
            Route::get('/{id}', [User::class, 'getUserById']);

            // Actualizar usuario
            Route::put('/{id}', [User::class, 'update']);

            // Eliminar usuario por ID
            Route::delete('/{id}', [User::class, 'delete'])->middleware('manager'); 
        });
    });
});