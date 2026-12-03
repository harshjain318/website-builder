<?php
use App\Http\Controllers\BusinessController as B;
use App\Http\Controllers\SiteController as S;
use Illuminate\Support\Facades\Route;

Route::get('/', [B::class, 'index'])->name('home');
Route::post('/businesses', [B::class, 'store'])->name('store');
Route::get('/businesses/{business}', [B::class, 'show'])->name('business');
Route::post('/businesses/{business}/sources', [B::class, 'addMore'])->name('addMore');
Route::post('/businesses/{business}/reingest', [B::class, 'reingest'])->name('reingest');
Route::post('/businesses/{business}/facts', [B::class, 'addFact'])->name('addFact');
Route::post('/questions/{question}/answer', [B::class, 'answer'])->name('answer');
Route::post('/facts/{fact}/delete', [B::class, 'deleteFact'])->name('fact.delete');
Route::post('/facts/{fact}/resolve', [B::class, 'resolve'])->name('resolve');

Route::post('/businesses/{business}/generate', [S::class, 'generate'])->name('generate');
Route::get('/businesses/{business}/editor', [S::class, 'editor'])->name('editor');
Route::post('/sections/{section}', [S::class, 'update'])->name('section.update');
Route::post('/sections/{section}/regenerate', [S::class, 'regenerate'])->name('section.regenerate');
Route::post('/sections/{section}/undo', [S::class, 'undo'])->name('section.undo');
Route::post('/businesses/{business}/publish', [S::class, 'publish'])->name('publish');
Route::post('/businesses/{business}/unpublish', [S::class, 'unpublish'])->name('unpublish');

Route::get('/s/{slug}', [S::class, 'show'])->name('public');
