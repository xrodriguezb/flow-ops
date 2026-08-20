<?php

use App\Interfaces\Http\Controllers\CurrentUserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/me', CurrentUserController::class)->name('me');
});
