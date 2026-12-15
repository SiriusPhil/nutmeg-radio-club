<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CallsignController;
use App\Http\Controllers\Admin\ClubController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Events\CalendarFeedController;
use App\Http\Controllers\Events\EventController;
use App\Http\Controllers\Posts\CommentController;
use App\Http\Controllers\Posts\PostController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Personal calendar feed: the secret in the address stands in for signing in.
Route::get('/calendar/{token}.ics', [CalendarFeedController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40,64}')->middleware('throttle:60,1')->name('calendar.feed');

Route::middleware(['auth', 'active'])->group(function () {
    // Account & security (reachable before 2FA is set up)
    Route::get('/account', [ProfileController::class, 'show'])->name('profile.security');
    Route::get('/account/recovery-codes', [ProfileController::class, 'recoveryCodes'])
        ->middleware('password.confirm')->name('profile.recovery-codes');

    Route::middleware('2fa')->group(function () {
        // Home page of widgets
        Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
        Route::post('/dashboard/widgets', [DashboardController::class, 'store'])->name('dashboard.widgets.store');
        Route::put('/dashboard/widgets/order', [DashboardController::class, 'reorder'])->name('dashboard.widgets.reorder');
        Route::patch('/dashboard/widgets/{widget}', [DashboardController::class, 'update'])->name('dashboard.widgets.update');
        Route::delete('/dashboard/widgets/{widget}', [DashboardController::class, 'destroy'])->name('dashboard.widgets.destroy');
        Route::post('/dashboard/reset', [DashboardController::class, 'reset'])->name('dashboard.reset');
        Route::post('/dashboard/save-default', [DashboardController::class, 'saveAsDefault'])->name('dashboard.save-default');

        // Posts
        Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
        Route::middleware('can:publish')->group(function () {
            Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
            Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
            Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
            Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
            Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
            Route::post('/posts/{post}/revisions/{revision}/restore', [PostController::class, 'restoreRevision'])->name('posts.revisions.restore');
            Route::post('/uploads/images', [UploadController::class, 'image'])->middleware('throttle:60,1')->name('uploads.images');

            Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
            Route::post('/events', [EventController::class, 'store'])->name('events.store');
            Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
            Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
            Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
        });
        Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
        Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:20,1')->name('comments.store');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

        // Events calendar
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::get('/events/feed', [EventController::class, 'feed'])->name('events.feed');
        Route::get('/calendar/subscribe', [CalendarFeedController::class, 'subscribe'])->name('calendar.subscribe');
        Route::post('/calendar/subscribe/reset', [CalendarFeedController::class, 'reset'])->name('calendar.subscribe.reset');
        Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/ics', [EventController::class, 'ics'])->name('events.ics');
        Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])->middleware('throttle:30,1')->name('events.rsvp');

        Route::get('/callsigns/{callsign}', [CallsignController::class, 'show'])
            ->middleware('throttle:120,1')
            ->where('callsign', '[A-Za-z0-9/]{3,16}')
            ->name('callsigns.show');

        Route::middleware('can:manage-users')->prefix('admin')->name('admin.')->group(function () {
            Route::resource('users', UserController::class)->except('show');
            Route::post('users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
        });

        Route::middleware('can:platform-admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('clubs', [ClubController::class, 'index'])->name('clubs.index');
            Route::get('clubs/create', [ClubController::class, 'create'])->name('clubs.create');
            Route::post('clubs', [ClubController::class, 'store'])->name('clubs.store');
            Route::post('clubs/{club}/toggle', [ClubController::class, 'toggle'])->name('clubs.toggle');
        });

        Route::get('/admin/audit-log', AuditLogController::class)
            ->middleware('can:view-audit-log')->name('admin.audit-log');
    });
});
