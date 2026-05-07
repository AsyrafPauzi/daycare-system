<?php

use Illuminate\Support\Facades\Route;

/** SPA shell (React): same Blade view for app + login — auth is client-side (Sanctum token). */
Route::view('/login', 'app');

Route::redirect('/', '/login');

Route::get('/welcome', function () {
    return view('welcome');
});
