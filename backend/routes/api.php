<?php

use Illuminate\Support\Facades\Route;

/*
 * Index of the API. Each module keeps its routes in routes/api/{version}/{module}.php;
 * this file only mounts them under their URL prefix and route name prefix.
 */
Route::prefix('v1')->name('v1.')->group(function (): void {
    Route::group([], base_path('routes/api/v1/health.php'));
    Route::prefix('auth')->name('auth.')->group(base_path('routes/api/v1/auth.php'));
});
