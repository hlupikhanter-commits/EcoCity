<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\SiteController;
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
Route::get('/teams', fn () => redirect('/profile'))->middleware('auth');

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
