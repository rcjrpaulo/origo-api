<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Projeto só de API: a raiz apenas informa onde ela fica.
Route::get('/', function () {
    return response()->json([
        'app' => config('app.name'),
        'api' => url('/api/v1'),
    ]);
});
