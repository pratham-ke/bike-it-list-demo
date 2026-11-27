<?php

use App\Http\Controllers\GpxController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\RouteController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::post('/routes', [RouteController::class, 'store']);
Route::get('/places/search', [PlaceController::class, 'search']);
Route::get('/places/reverse', [PlaceController::class, 'reverse']);
Route::get('/places/nearby', [PlaceController::class, 'nearby']);
Route::post('/gpx/import', [GpxController::class, 'import']);
Route::post('/gpx/export', [GpxController::class, 'export']);
