<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Artisan;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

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
})->middleware(['auth']);