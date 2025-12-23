<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BuyerController as BuyerController;
use App\Http\Controllers\Api\TopicController as TopicController;
use App\Http\Controllers\Api\ProduceController as ProduceController;
use App\Http\Controllers\Api\FarmingActivityController as FarmingActivityController;
use App\Http\Controllers\Api\ExpertQuestionController as ExpertQuestionController;
use App\Http\Controllers\Api\CommentController as CommentController;
use App\Http\Controllers\havenUtil;
use App\Http\Controllers\Api\SubTopicController;
use App\Http\Controllers\BuyerSupplierController;
use App\Http\Controllers\FinancialInstitutionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('login', [AuthController::class, 'login'])->name('login.api'); // Login

Route::get('/topics', [TopicController::class, 'index']);
Route::patch('/topics/{topic}', [TopicController::class, 'update']);//for now
// Route::put('/topics/{topic}', [TopicController::class, 'update']);//for now, now in web.php
Route::get('/topics/{topic}', [TopicController::class, 'show']);
Route::delete('/topics/{topic}', [TopicController::class, 'destroy']);//for now
// Route::post('/topics', [TopicController::class, 'store']);//for now , now in web.php

Route::get('/subtopics',[SubTopicController::class,'index']);
Route::get('/subtopics/{subTopic}',[SubTopicController::class,'show']);
Route::put('/subtopics/{subTopic}',[SubTopicController::class,'update']);//for now
Route::patch('/subtopics/{subTopic}',[SubTopicController::class,'update']);//for now
Route::delete('/subtopics/{subTopic}',[SubTopicController::class,'destroy']);
Route::post('/subtopics',[SubTopicController::class,'store']);//for now

Route::prefix('financial-institutions')
    ->controller(FinancialInstitutionController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::post('/', 'store');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
});


//produces
Route::get('/produces',[ProduceController::class,'index']);
// Route::resource('/',[ProduceController::class],'produceDash');


Route::get('/market-prices', [ProduceController::class, 'index']);

Route::get('/farming-activities', [FarmingActivityController::class, 'index']);

Route::get('/expert-questions', [ExpertQuestionController::class, 'index']);

Route::post('/submit-expert-question', [ExpertQuestionController::class, 'store'])->middleware('auth:sanctum');

Route::prefix('questions/{expertQuestionId}')->group(function () {
    Route::get('comments', [CommentController::class, 'index']);
    Route::post('comments', [CommentController::class, 'store']);
});

Route::prefix('buyer-suppliers')->group(function () {

    Route::get('/', [BuyerSupplierController::class, 'index'])
        ->name('buyer-suppliers.index');

    Route::get('/{buyer-suppliers}', [BuyerSupplierController::class, 'show'])
        ->name('buyer-suppliers.show');

});

Route::put('comments/{comment}', [CommentController::class, 'update']);
Route::delete('comments/{comment}', [CommentController::class, 'destroy']);

Route::get('/farmlink-version', [havenUtil::class, 'appversion'])->name('farmlink-version');
