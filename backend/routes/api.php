<?php

use App\Interfaces\Http\Controllers\Cases\AssignCaseController;
use App\Interfaces\Http\Controllers\Cases\CaseActivityController;
use App\Interfaces\Http\Controllers\Cases\CaseCommentController;
use App\Interfaces\Http\Controllers\Cases\CaseController;
use App\Interfaces\Http\Controllers\Cases\CloseCaseController;
use App\Interfaces\Http\Controllers\Cases\EscalateCaseController;
use App\Interfaces\Http\Controllers\Cases\ReopenCaseController;
use App\Interfaces\Http\Controllers\Cases\ResolveCaseController;
use App\Interfaces\Http\Controllers\Cases\StartCaseController;
use App\Interfaces\Http\Controllers\CurrentUserController;
use App\Interfaces\Http\Controllers\Exports\CaseExportController;
use App\Interfaces\Http\Controllers\Users\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/me', CurrentUserController::class)->name('me');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');

    Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
    Route::post('/cases', [CaseController::class, 'store'])->name('cases.store');
    Route::get('/cases/{case}', [CaseController::class, 'show'])->name('cases.show');

    Route::post('/cases/{case}/assign', AssignCaseController::class)->name('cases.assign');
    Route::post('/cases/{case}/start', StartCaseController::class)->name('cases.start');
    Route::post('/cases/{case}/escalate', EscalateCaseController::class)->name('cases.escalate');
    Route::post('/cases/{case}/resolve', ResolveCaseController::class)->name('cases.resolve');
    Route::post('/cases/{case}/reopen', ReopenCaseController::class)->name('cases.reopen');
    Route::post('/cases/{case}/close', CloseCaseController::class)->name('cases.close');

    Route::get('/cases/{case}/activity', [CaseActivityController::class, 'index'])->name('cases.activity');
    Route::get('/cases/{case}/comments', [CaseCommentController::class, 'index'])->name('cases.comments.index');
    Route::post('/cases/{case}/comments', [CaseCommentController::class, 'store'])->name('cases.comments.store');

    Route::get('/case-exports', [CaseExportController::class, 'index'])->name('case-exports.index');
    Route::post('/case-exports', [CaseExportController::class, 'store'])
        ->middleware('throttle:exports')
        ->name('case-exports.store');
    Route::get('/case-exports/{caseExport}', [CaseExportController::class, 'show'])->name('case-exports.show');
    Route::get('/case-exports/{caseExport}/download', [CaseExportController::class, 'download'])
        ->name('case-exports.download');
});
