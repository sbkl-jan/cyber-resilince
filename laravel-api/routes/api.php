<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventIngestionController;
use App\Http\Controllers\IncidentController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware('role:Administrator,Security Analyst,Ingestion Client')->group(function () {
        Route::post('/events', [EventIngestionController::class, 'store'])
            ->middleware('throttle:60,1');
        Route::post('/events/import/csv', [EventIngestionController::class, 'import'])
            ->middleware('throttle:10,1');
        Route::get('/events/{event}', [EventIngestionController::class, 'show']);
    });

    Route::middleware('role:Administrator,Security Analyst')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'summary']);
        Route::get('/events', [DashboardController::class, 'events']);
        Route::get('/alerts', [AlertController::class, 'index']);
        Route::patch('/alerts/{alert}/assign', [AlertController::class, 'assign'])
            ->middleware('role:Administrator,Security Analyst');
        Route::post('/alerts/{alert}/investigate', [AlertController::class, 'investigate']);
        Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve']);

        Route::get('/incidents', [IncidentController::class, 'index']);
        Route::post('/incidents', [IncidentController::class, 'store']);
        Route::get('/incidents/{incident}', [IncidentController::class, 'show']);
        Route::patch('/incidents/{incident}/assign', [IncidentController::class, 'assign']);
        Route::post('/incidents/{incident}/transition', [IncidentController::class, 'transition']);
        Route::post('/incidents/{incident}/notes', [IncidentController::class, 'addNote']);
    });
});
