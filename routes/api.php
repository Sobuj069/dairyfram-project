<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FarmDataController;
use App\Http\Controllers\Api\V1\OperationsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth.api')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        Route::get('/farms', [FarmDataController::class, 'farms']);
        Route::get('/dashboard', [FarmDataController::class, 'dashboard']);

        Route::get('/animals', [FarmDataController::class, 'animals']);
        Route::get('/animals/by-tag/{tagNo}', [FarmDataController::class, 'findByTag']);
        Route::get('/animals/{animal}', [FarmDataController::class, 'showAnimal']);

        Route::get('/sheds', [FarmDataController::class, 'sheds']);
        Route::get('/batches', [FarmDataController::class, 'batches']);
        Route::get('/feed-items', [FarmDataController::class, 'feedItems']);

        Route::post('/milk-records', [OperationsController::class, 'storeMilkRecord']);
        Route::post('/feed-consumptions', [OperationsController::class, 'storeFeedConsumption']);

        Route::get('/milk-deliveries', [OperationsController::class, 'milkDeliveries']);
        Route::post('/milk-deliveries', [OperationsController::class, 'storeMilkDelivery']);

        Route::get('/qurbani-animals', [OperationsController::class, 'qurbaniAnimals']);
        Route::post('/qurbani-animals/{qurbaniAnimal}/book', [OperationsController::class, 'bookQurbaniAnimal']);
    });
});
