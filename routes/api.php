<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\EntryController as ApiEntryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('/health', fn () => response()->json(['ok' => true]));
    Route::get('/entries', [ApiEntryController::class, 'index']);
    Route::get('/entries/{slug}', [ApiEntryController::class, 'show']);

    Route::middleware('auth:sanctum')->prefix('admin')->group(function (): void {
        Route::post('/entries', [ApiEntryController::class, 'store']);
        Route::patch('/entries/{entry}', [ApiEntryController::class, 'update']);
        Route::delete('/entries/{entry}', [ApiEntryController::class, 'destroy']);
    });
});
