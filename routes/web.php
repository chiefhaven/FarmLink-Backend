<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Api\TopicController;
use App\Http\Controllers\Api\ProduceController;
use App\Http\Controllers\Api\ProducePriceController;
use App\Http\Controllers\Api\SubTopicController;
use App\Http\Controllers\BuyerSupplierController;
use App\Http\Controllers\FinancialInstitutionController;
use App\Http\Controllers\Api\ExpertQuestionController;
use App\Http\Middleware\EnsurePermission;
use App\Http\Controllers\UserManagementController;

//web Controllers
use App\Http\Controllers\CategoryController;

//prop classes
use App\Models\Produce;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('/privacy', function () {
    return Inertia::render('PrivacyPolicy');
})->name('privacy');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified', EnsurePermission::class.':view-dashboard'])->name('dashboard');

Route::get('topics', function () {
    return Inertia::render('topics/Topics');
})->middleware(['auth', 'verified', EnsurePermission::class.':manage-content'])->name('topics');

Route::prefix('/topics')
    ->controller(TopicController::class)
    ->middleware(['auth', 'verified', EnsurePermission::class.':manage-content'])
    ->group(function () {
        Route::post('/','store')->name('topics.store');
        Route::put('/{topic}','update')->name('topics.update');
        Route::delete('{topic}',  'destroy');//for now
    });

Route::prefix('/subtopics')->controller(SubTopicController::class)->middleware(['auth', 'verified', EnsurePermission::class.':manage-content'])->group(function(){
      Route::post('/','store');
      Route::put('/{subTopic}','update');
      Route::get('/management','manage');
});
Route::get('subtopics',[TopicController::class,'topicDetails'])->middleware(['auth', 'verified', EnsurePermission::class.':manage-content'])->name('subtopics');//this populates the topics page for now

Route::prefix('/crops')->controller(ProduceController::class)->middleware(['auth','verified', EnsurePermission::class.':manage-crops'])->group(function(){

    Route::get('','produceDash')->name('crops');
    Route::post('', 'store')->name('crops.store');
    Route::get('/{produce}','show')->name('crops.show');
    Route::delete('/{produce}','destroy')->name('crops.destroy');
    Route::put('/{produce}','update')->name('crops.update');
});

Route::prefix('market-prices')->controller(ProducePriceController::class)->middleware(['auth', 'verified', EnsurePermission::class.':manage-market-prices'])->group(function(){

    Route::get('', function () {
        $market_prices=Produce::with(['prices'=>function($query){
            $query->with('buyersSuppliers');
        }])->get();
        return Inertia::render('market-prices/marketPrices',[
            //passing the price prop
            'prices'=>$market_prices,
        ]);
    })->name('market-prices');
    Route::delete('/{producePrice}', 'destroy')->name('prices.destroy');
    Route::post('', 'store')->name('prices.store');
    Route::put('/{producePrice}', 'update')->name('prices.update');
});



Route::prefix('categories')->controller(CategoryController::class)->middleware(['auth', 'verified', EnsurePermission::class.':manage-content'])->group(function(){
    // Route::get('/{category}','show')->name('categories.show');
    Route::get('','index')->name('categories.index');
    Route::get('/{category}','show')->name('categories.show');
    Route::post('','store')->name('categories.store');
    Route::delete('/{category}','destroy')->name('categories.destroy');
    Route::put('/{category}','update')->name('categories.update');
});

Route::prefix('/financial-institutions')->controller(FinancialInstitutionController::class)->middleware(['auth', 'verified', EnsurePermission::class.':manage-financial-institutions'])->group(function(){
    Route::get('','render')->name('finInst.render');
    Route::post('/', 'store');
    Route::put('/{id}', 'update')->name('finInst.update');
    Route::delete('/{financialInstitution}', 'destroy');
});

Route::get('administrators', [UserManagementController::class, 'administrators'])
    ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
    ->name('administrators');

Route::get('experts', [UserManagementController::class, 'experts'])
    ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
    ->name('experts');

Route::get('farmers', [UserManagementController::class, 'farmers'])
    ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
    ->name('farmers');

Route::prefix('users')->controller(UserManagementController::class)->group(function () {
    Route::get('', 'index')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
        ->name('users.index');

    Route::put('/{user}', 'updateUser')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
        ->name('users.update');

    Route::delete('/{user}', 'destroyUser')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
        ->name('users.destroy');

    Route::put('/{user}/role', 'updateRole')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-users'])
        ->name('users.role.update');
});

Route::prefix('users/roles')->controller(UserManagementController::class)->group(function () {
    Route::get('', 'roles')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-roles'])
        ->name('roles.index');

    Route::get('/{role}/edit', 'editRole')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-roles'])
        ->name('roles.edit');

    Route::post('', 'storeRole')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-roles'])
        ->name('roles.store');

    Route::put('/{role}', 'updateRolePermissions')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-roles'])
        ->name('roles.update');

    Route::post('/permissions', 'storePermission')
        ->middleware(['auth', 'verified', EnsurePermission::class.':manage-permissions'])
        ->name('permissions.store');
});

Route::prefix('expert-questions')->controller(ExpertQuestionController::class)->middleware(['auth', 'verified', EnsurePermission::class.':manage-expert-questions'])->group(function () {
    Route::get('','render');
    Route::get('all', 'forWebAdmin');
    Route::put('/{expertQuestion}','update');
});

//change signature to buyers_suppliers
// new signature
Route::prefix('buyers-suppliers')->controller(BuyerSupplierController::class)->middleware(['auth', 'verified', EnsurePermission::class.':manage-buyers-suppliers'])->group(function(){
    Route::get('','render')->name('buyers-suppliers.index');
    Route::get('/all','getAllBuyerSuppliers')->name('buyers-suppliers.all');
    Route::post('','storeWeb')->name('buyers-suppliers.store');
    Route::put('/{buyerSupplier}','update')->name('buyers-suppliers.update');
    Route::delete('/{buyerSupplier}','destroy')->name('buyers-suppliers.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

// Route::get('/run-storage-link', function () {
//     try {
//         Artisan::call('storage:link');
//         return 'Storage link created successfully!';
//     } catch (\Exception $e) {
//         return 'Failed to create storage link: ' . $e->getMessage();
//     }
// });

Route::get('/migrate', function () {
    // Check that the environment is not production before running the migration
    if (app()->environment('production')) {
        abort(403, 'Unauthorized action.');
    }

    // Ensure the user has an appropriate role or permission (e.g., 'admin')
    // if (!auth()->user()->hasRole('superAdmin')) {
    //     abort(403, 'Unauthorized action.');
    // }

    // Run the migration with the '--force' flag
    Artisan::call('migrate', ['--force' => true]);
    return response()->json(['message' => 'Database migration completed successfully!']);
})->middleware(['auth', 'verified', EnsurePermission::class.':run-system-tasks']);
