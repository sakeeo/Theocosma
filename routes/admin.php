<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (): Response => response('Admin Dashboard', 200))
    ->name('dashboard');

Route::resource('users', UserController::class)->except(['show']);

Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
