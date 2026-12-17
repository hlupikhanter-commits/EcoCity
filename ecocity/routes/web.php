<?php

use App\Http\Controllers\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing'));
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
