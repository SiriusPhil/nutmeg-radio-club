<?php

/*
| Members module. Loaded with ['web', 'auth', 'active', '2fa'] middleware
| from bootstrap/app.php.
*/

use App\Http\Controllers\Members\MemberController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:view-members')->group(function () {
    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::get('/members/create', [MemberController::class, 'create'])->middleware('can:manage-members')->name('members.create');
    Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');

    Route::middleware('can:manage-members')->group(function () {
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::post('/members/quick', [MemberController::class, 'quickAdd'])->name('members.quick');
        Route::get('/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
    });
});
