<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->middleware('can:dashboard.view')
    ->name('dashboard');

Route::resource('users', UserController::class)->except(['show']);

Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
