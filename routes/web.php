<?php

use App\Models\Page;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/preview/pages/{page}', function (Page $page) {
    return response($page->title, 200);
})->middleware('signed')->name('public.pages.preview');
