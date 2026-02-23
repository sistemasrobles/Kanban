<?php

use App\Http\Controllers\API\AttachmentController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\TaskController;
use App\Http\Controllers\API\TaskProgressController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\ZoneController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public — Auth
    Route::post('/login', [AuthController::class, 'login']);

    // Protected
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/me', [AuthController::class, 'updateProfile']);

        // Zones (read for all, write for admin)
        Route::get('/zones', [ZoneController::class, 'index']);
        Route::get('/zones/{zone}', [ZoneController::class, 'show']);
        Route::middleware('role:admin')->group(function () {
            Route::post('/zones', [ZoneController::class, 'store']);
            Route::put('/zones/{zone}', [ZoneController::class, 'update']);
            Route::delete('/zones/{zone}', [ZoneController::class, 'destroy']);
        });

        // Tasks
        Route::get('/tasks', [TaskController::class, 'index']);
        Route::get('/dashboard', [TaskController::class, 'dashboard']);
        Route::get('/tasks/{task}', [TaskController::class, 'show']);
        Route::put('/tasks/{task}', [TaskController::class, 'update']);
        Route::middleware('role:admin|supervisor')->group(function () {
            Route::post('/tasks', [TaskController::class, 'store']);
            Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);
        });

        // Task Progress
        Route::get('/tasks/{task}/progress', [TaskProgressController::class, 'index']);
        Route::post('/tasks/{task}/progress', [TaskProgressController::class, 'store']);
        Route::get('/tasks/{task}/progress/{progress}', [TaskProgressController::class, 'show']);
        Route::put('/tasks/{task}/progress/{progress}', [TaskProgressController::class, 'update']);
        Route::delete('/tasks/{task}/progress/{progress}', [TaskProgressController::class, 'destroy']);

        // Attachments
        Route::get('/tasks/{task}/attachments', [AttachmentController::class, 'index']);
        Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'upload']);
        Route::get('/tasks/{task}/attachments/{attachment}/download', [AttachmentController::class, 'download']);
        Route::delete('/tasks/{task}/attachments/{attachment}', [AttachmentController::class, 'destroy']);

        // Users (admin + supervisor read, admin write)
        Route::middleware('role:admin|supervisor')->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::get('/users/{user}', [UserController::class, 'show']);
        });
        Route::middleware('role:admin')->group(function () {
            Route::post('/users', [UserController::class, 'store']);
            Route::put('/users/{user}', [UserController::class, 'update']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
        });
    });
});
