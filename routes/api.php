<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TopicController as TopicController;
use App\Http\Controllers\Api\ProduceController as ProduceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('login', [AuthController::class, 'login'])->name('login.api'); // Login

Route::get('/topics', [TopicController::class, 'index']);

Route::get('/market-prices', [ProduceController::class, 'index']);


