<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

foreach (['login', 'register'] as $page) {
    Route::get('/'.$page, [AccountController::class, 'form'])->middleware('guest')->name($page);
    Route::post('/'.$page, [AccountController::class, 'submit'])->middleware('guest');
}
Route::middleware('auth')->controller(AccountController::class)->group(function () {
    Route::post('/logout', 'logout');
    Route::get('/profile', 'profile');
    Route::get('/profile/password', 'form');
    Route::post('/profile', 'submit');
    Route::post('/profile/password', 'submit');
});

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home');
    Route::get('/about', 'about');
    Route::get('/events', 'events');
    Route::get('/events/{id}', 'detail');
    Route::get('/sitemap.xml', 'sitemap');
    Route::get('/robots.txt', 'robots');
});
Route::controller(VolunteerController::class)->group(function () {
    Route::view('/volunteer', 'volunteer');
    Route::post('/volunteer', 'send')->middleware('guest');
    Route::view('/volunteer/thanks', 'thanks');
    Route::middleware(['auth', 'can:admin'])->group(function () {
        Route::get('/applications', 'index');
        Route::post('/applications/{id}', 'review');
    });
});
Route::middleware('auth')->controller(TeamController::class)->group(function () {
    Route::get('/teams', 'index');
    Route::get('/teams/new', 'form')->middleware('can:member');
    Route::get('/teams/{id}/edit', 'form')->middleware('can:captain,id');
    Route::post('/teams', 'save')->middleware('can:member');
    Route::put('/teams/{id}', 'save')->middleware('can:captain,id');
    Route::get('/teams/{id}', 'show');
    Route::post('/teams/{id}/{op}/{target?}', 'act')->whereIn('op', ['apply', 'withdrawn', 'approved', 'rejected', 'leave', 'exclude', 'transfer'])->whereNumber('target');
});
Route::controller(InviteController::class)->group(function () {
    Route::get('/invite/{token}', 'show');
    Route::post('/invite/{token}', 'accept')->middleware(['auth', 'can:member']);
    Route::post('/teams/{id}/invitations/{target?}', 'manage')->middleware(['auth', 'can:captain,id'])->whereNumber('target');
});
Route::middleware(['auth', 'can:admin'])->controller(UserController::class)->group(function () {
    Route::get('/users', 'index');
    Route::get('/users/export.csv', 'index');
    Route::post('/users/{id}/block', 'block');
});
Route::middleware(['auth', 'can:admin'])->controller(EventController::class)->group(function () {
    Route::get('/events/new', 'form');
    Route::get('/events/{id}/edit', 'form');
    Route::post('/events', 'save');
    Route::put('/events/{id}', 'save');
    Route::delete('/events/{id}', 'remove');
});
Route::post('/events/{id}/status', [EventController::class, 'status'])->middleware(['auth', 'can:admin']);
Route::middleware('auth')->controller(BookingController::class)->group(function () {
    Route::post('/events/{id}/{op}', 'captain')->whereIn('op', ['register', 'wait', 'withdraw'])->middleware('can:member');
    Route::post('/events/{id}/exclude/{target}', 'exclude')->middleware('can:admin')->whereNumber('target');
    Route::post('/events/{id}/attendance', 'attendance')->middleware('can:admin');
});
Route::middleware('auth')->controller(InboxController::class)->group(function () {
    Route::get('/notifications', 'index');
    Route::post('/notifications/read/{id?}', 'read');
    Route::get('/audit', 'audit')->middleware('can:admin');
});
Route::middleware(['auth', 'can:admin'])->controller(ReportController::class)->group(function () {
    Route::get('/reports', 'index');
    Route::get('/reports/events/{id}.csv', 'export');
});
