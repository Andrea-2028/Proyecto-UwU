<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\JWTMiddleware;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);      // Login con 2FA
    Route::post('verify-2fa', [AuthController::class, 'verify2fa']); // Verificar código
    Route::post('users/refresh-token', [AuthController::class, 'refreshToken']);

    //Funciones para restablecer contraseña
    Route::post('UsOp/passResetRequest', [AuthController::class, 'passResetRequest']);
    Route::post('UsOp/validatorCode', [AuthController::class, 'validatorCode']);
    Route::post('UsOp/changePassword', [AuthController::class, 'changePassword']);
});



Route::middleware([JWTMiddleware::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('my-profile', [UserController::class, 'myProfile']);

    Route::prefix('users')->group(function () {
        Route::post('registerAdmin', [UserController::class, 'registerAdmin']);   // Crear un admin
        Route::post('registerVisit', [UserController::class, 'registerVisit']);   // Crear un visitante
    });
});