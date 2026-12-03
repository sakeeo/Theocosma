<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContactSubmissionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->middleware('can:dashboard.view')
    ->name('dashboard');

Route::resource('pages', PageController::class)->except(['show']);
Route::post('pages/{page}/preview-link', [PageController::class, 'previewLink'])->name('pages.preview-link');

Route::resource('categories', CategoryController::class)->except(['show']);
Route::resource('posts', PostController::class)->except(['show']);

Route::get('media', [MediaController::class, 'index'])->name('media.index');
Route::get('media/picker', [MediaController::class, 'picker'])->name('media.picker');
Route::post('media', [MediaController::class, 'store'])->name('media.store');
Route::patch('media/{mediaAsset}', [MediaController::class, 'update'])->name('media.update');
Route::delete('media/{mediaAsset}', [MediaController::class, 'destroy'])->name('media.destroy');

Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
Route::get('menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
Route::put('menus/{menu}', [MenuController::class, 'update'])->name('menus.update');

Route::resource('redirects', RedirectController::class)->except(['show']);

Route::get('contact-submissions', [ContactSubmissionController::class, 'index'])->name('contacts.index');
Route::get('contact-submissions/{submission}', [ContactSubmissionController::class, 'show'])->name('contacts.show');
Route::patch('contact-submissions/{submission}/status', [ContactSubmissionController::class, 'updateStatus'])->name('contacts.status');
Route::delete('contact-submissions/{submission}', [ContactSubmissionController::class, 'destroy'])->name('contacts.destroy');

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
