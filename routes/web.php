<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FlickrController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/flickr', [FlickrController::class, 'index'])->name('flickr.index');
Route::get('/flickr/photosets', [FlickrController::class, 'photosets'])->name('flickr.photosets');
Route::get('/flickr/photosets/{photoset}/photos', [FlickrController::class, 'photos'])->name('flickr.photos');
