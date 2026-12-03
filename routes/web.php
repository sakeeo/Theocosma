<?php

use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('/', [PageController::class, 'home'])->name('public.home');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('public.robots');

Route::post('/contact/submit', [ContactController::class, 'submit'])
    ->middleware([ProtectAgainstSpam::class, 'throttle:contact-form'])
    ->name('public.contact.submit');

Route::get('/preview/pages/{page}', [PageController::class, 'preview'])
    ->middleware('signed')
    ->name('public.pages.preview');

Route::get('/blog', [BlogController::class, 'index'])->name('public.blog.index');
Route::get('/blog/category/{category:slug}', [BlogController::class, 'category'])->name('public.blog.category');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('public.blog.show');

Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!(?:admin|login|logout|register|forgot-password|reset-password|blog|preview|up|api|storage)$)[a-z0-9]+(?:-[a-z0-9]+)*$')
    ->name('public.pages.show');
