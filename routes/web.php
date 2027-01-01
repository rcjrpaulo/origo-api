<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// API-only project: the root just tells where the API is.
Route::get('/', function () {
    return response()->json([
        'app' => config('app.name'),
        'api' => url('/api/v1'),
    ]);
});
