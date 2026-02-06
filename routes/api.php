<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\Api\TodoController;
use App\Http\Controllers\Api\JlptController;
use Illuminate\Support\Facades\Route;



Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register');

Route::middleware('auth:api')->group(function () {
    Route::get('/user', [AuthController::class, 'user'])->name('user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::apiResource('todos', TodoController::class);

    // JLPT Routes
    Route::post('/jlpt/start', [JlptController::class, 'startExam']);
    Route::post('/jlpt/answer', [JlptController::class, 'submitAnswer']);
    Route::post('/jlpt/finish', [JlptController::class, 'finishExam']);
    Route::get('/jlpt/history', [JlptController::class, 'getHistory']);
    Route::get('/jlpt/unlocked-levels', [JlptController::class, 'getUnlockedLevels']);
});
