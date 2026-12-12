<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\JobApplicationController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

Route::get('/', function () {
    return redirect()->route('applications.index');
})->name('home');

// Fortify registers POST /register without a throttle, and its service
// provider boots before this file is loaded, so re-registering the route
// here overrides Fortify's definition and adds rate limiting.
Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware(['guest:'.config('fortify.guard'), 'throttle:register'])
    ->name('register.store');

Route::middleware('auth')->group(function () {
    Route::resource('applications', JobApplicationController::class);
    Route::resource('companies', CompanyController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
