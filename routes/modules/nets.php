<?php

/*
| Net Attendance module. Loaded with ['web', 'auth', 'active', '2fa'] middleware
| from bootstrap/app.php.
*/

use App\Http\Controllers\Nets\NetCheckInController;
use App\Http\Controllers\Nets\NetController;
use Illuminate\Support\Facades\Route;

Route::group([], function () {
    Route::get('/nets', [NetController::class, 'index'])->name('nets.index');
    Route::get('/nets/create', [NetController::class, 'create'])->middleware('can:run-nets,club')->name('nets.create');
    Route::get('/nets/{net}', [NetController::class, 'show'])->name('nets.show');
    Route::get('/nets/{net}/export', [NetController::class, 'export'])->name('nets.export');
    Route::get('/nets/{net}/report', [NetController::class, 'report'])->name('nets.report');

    Route::middleware('can:run-nets,club')->group(function () {
        Route::post('/nets', [NetController::class, 'store'])->name('nets.store');
        Route::get('/nets/{net}/edit', [NetController::class, 'edit'])->name('nets.edit');
        Route::put('/nets/{net}', [NetController::class, 'update'])->name('nets.update');
        Route::delete('/nets/{net}', [NetController::class, 'destroy'])->name('nets.destroy');
        Route::post('/nets/{net}/close', [NetController::class, 'close'])->name('nets.close');
        Route::post('/nets/{net}/reopen', [NetController::class, 'reopen'])->name('nets.reopen');

        Route::post('/nets/{net}/check-ins', [NetCheckInController::class, 'store'])
            ->middleware('throttle:240,1')->name('nets.check-ins.store');
        Route::patch('/nets/{net}/check-ins/{checkIn}', [NetCheckInController::class, 'update'])
            ->name('nets.check-ins.update');
        Route::post('/nets/{net}/check-ins/{checkIn}/refresh', [NetCheckInController::class, 'refresh'])
            ->middleware('throttle:60,1')->name('nets.check-ins.refresh');
        Route::delete('/nets/{net}/check-ins/{checkIn}', [NetCheckInController::class, 'destroy'])
            ->name('nets.check-ins.destroy');
    });
});
