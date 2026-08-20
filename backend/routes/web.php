<?php

use App\Interfaces\Http\Controllers\Auth\LoginController;
use App\Interfaces\Http\Controllers\Auth\LogoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['service' => 'flowops-api', 'status' => 'ok']));

Route::post('/login', LoginController::class)->middleware('throttle:login')->name('login');
Route::post('/logout', LogoutController::class)->middleware('auth:sanctum')->name('logout');
