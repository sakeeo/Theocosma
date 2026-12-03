<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->middleware('can:dashboard.view')
    ->name('dashboard');

Route::resource('users', UserController::class)->except(['show']);

Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');

Route::get('settings/{group?}', [SettingsController::class, 'edit'])
    ->middleware('can:settings.manage')
    ->name('settings.index');
Route::put('settings/{group?}', [SettingsController::class, 'update'])
    ->middleware('can:settings.manage')
    ->name('settings.update');

Route::get('activity-logs', [ActivityLogController::class, 'index'])
    ->middleware('can:activity_logs.view')
    ->name('activity-logs.index');
