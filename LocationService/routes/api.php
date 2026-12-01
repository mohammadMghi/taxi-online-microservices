<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



Route::post('/v1/locations/driver_current', [App\Http\Controllers\UpdateDriverLocationController::class, 'updateLocation']);
Route::get('/v1/locations/driver_current', [App\Http\Controllers\GetCurrentLocationController::class, 'index']);
