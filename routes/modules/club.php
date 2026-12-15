<?php

/*
| Club home and club settings, under /clubs/{club}.
*/

use App\Http\Controllers\Clubs\ClubDashboardController;
use App\Http\Controllers\Clubs\ClubSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', ClubDashboardController::class)->name('club.dashboard');

Route::middleware('can:manage-club,club')->prefix('settings')->name('club.settings.')->group(function () {
    Route::get('/', [ClubSettingsController::class, 'edit'])->name('edit');
    Route::put('/', [ClubSettingsController::class, 'update'])->name('update');
    Route::post('/team', [ClubSettingsController::class, 'addPerson'])->name('team.add');
    Route::put('/team/{user}', [ClubSettingsController::class, 'changeRole'])->name('team.role');
    Route::delete('/team/{user}', [ClubSettingsController::class, 'removePerson'])->name('team.remove');
});
