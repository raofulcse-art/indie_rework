<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/teams/create', [TeamController::class, 'create'])
        ->middleware('verified')
        ->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])
        ->middleware('verified')
        ->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])
        ->middleware('verified')
        ->name('teams.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
