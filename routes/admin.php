<?php

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (): Response => response('Admin Dashboard', 200))
    ->name('dashboard');
