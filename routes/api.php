<?php

declare(strict_types=1);

use App\Http\Controllers\api\v1\AuthController;
use App\Http\Controllers\api\v1\ClientController;
use App\Http\Controllers\api\v1\PlanController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'v1'], function () {
    /*
     * Authentication Routes
     * */
    Route::group(['prefix' => 'auth'], function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->name('register');

        Route::post('/login', [AuthController::class, 'login'])
            ->name('login');

        Route::group(['middleware' => 'auth:sanctum'], function () {
            Route::get('/user', [AuthController::class, 'user'])
                ->name('user');

            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('logout');

            Route::post('/logout-all-devices', [AuthController::class, 'logoutAllDevices'])
                ->name('logoutAllDevices');
        });
    });

    Route::group(['middleware' => 'auth:sanctum'], function () {
        /*
         * Client Routes
         * */
        Route::apiResource('clients', ClientController::class);

        /*
         * Plan Routes
         * */
        Route::apiResource('plans', PlanController::class)->only('index');
    });
});
