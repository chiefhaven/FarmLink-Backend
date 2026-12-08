<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TopicController as TopicController;
use App\Http\Controllers\Api\ProduceController as ProduceController;
use App\Http\Controllers\Api\ProducePriceController as ProducePriceController;
use App\Http\Controllers\Api\FarmingActivityController as FarmingActivityController;
use App\Http\Controllers\Api\ExpertQuestionController as ExpertQuestionController;
use App\Http\Controllers\Api\CommentController as CommentController;
use App\Http\Controllers\Api\CropDiagnosisController;
use App\Http\Controllers\havenUtil;
use App\Http\Controllers\Api\SubTopicController;
use App\Http\Controllers\BuyerSupplierController;
use App\Http\Controllers\FinancialInstitutionController;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('login', [AuthController::class, 'login'])->name('login.api'); // Login
Route::post('register', [AuthController::class, 'register'])->name('register.api'); // register

Route::prefix('topics')->controller(TopicController::class)->group(function () {
    Route::get('/','index');
    Route::get('/{topic}','show');
    Route::post('/', 'store')
        ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-content']);
    Route::put('/{topic}', 'update')
        ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-content']);
    Route::delete('/{topic}', 'destroy')
        ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-content']);
});

Route::prefix('subtopics')->controller(SubTopicController::class)->group(function () {
    Route::get('/','index');
    Route::get('/{subTopic}','show');
    Route::delete('/{subTopic}','destroy')
        ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-content']);
});


Route::prefix('financial-institutions')
    ->controller(FinancialInstitutionController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::post('/', 'store')
            ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-financial-institutions']);
        Route::put('/{id}', 'update')
            ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-financial-institutions']);
        Route::delete('/{id}', 'destroy')
            ->middleware(['auth:sanctum', 'verified', EnsurePermission::class.':manage-financial-institutions']);
});


//produces
Route::get('/produces',[ProduceController::class,'index']);
// Route::resource('/',[ProduceController::class],'produceDash');


Route::prefix('/market-prices')->controller(ProducePriceController::class)->group(function(){
    Route::get('', 'indexJson')->name('market-prices.indexJson');
    Route::get('/all', 'getAll')->name('market-prices.getAll');
})->middleware(['auth','verified']);

Route::get('/farming-activities', [FarmingActivityController::class, 'index']);

Route::get('/expert-questions', [ExpertQuestionController::class, 'index'])
    ->middleware('auth:sanctum');

Route::post('/submit-expert-question', [ExpertQuestionController::class, 'store'])->middleware('auth:sanctum');

Route::post('/crop-diagnosis', [CropDiagnosisController::class, 'store'])->middleware('auth:sanctum');

Route::prefix('questions/{expertQuestionId}')->group(function () {
    Route::get('comments', [CommentController::class, 'index']);
    Route::post('comments', [CommentController::class, 'store']);
});

Route::prefix('buyer-suppliers')->group(function () {
    Route::get('/', [BuyerSupplierController::class, 'index'])
        ->name('buyer-suppliers.index');

    Route::get('/type/{type}', [BuyerSupplierController::class, 'getBuyerSuppliersByType'])
        ->name('buyer-suppliers.byType');

    Route::get('/{buyerSupplier}', [BuyerSupplierController::class, 'show'])
        ->name('buyer-suppliers.show');
});

Route::put('comments/{comment}', [CommentController::class, 'update']);
Route::delete('comments/{comment}', [CommentController::class, 'destroy']);

Route::get('/farmlink-version', [havenUtil::class, 'appversion'])->name('farmlink-version');

//for testing the getMarkets
Route::get('markets',[ProducePriceController::class,'getMarkets'])->name('producePrices.markets');
