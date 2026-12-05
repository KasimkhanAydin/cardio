<?php

use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FavoritesController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalActController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProtocolController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\SuggestController;
use App\Http\Controllers\UpdatesController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/search', SearchController::class)->name('search');
Route::get('/search/suggest', SuggestController::class)->middleware('throttle:120,1')->name('search.suggest');
Route::get('/catalog', CatalogController::class)->name('catalog');
Route::get('/protocols/{protocol:slug}', [ProtocolController::class, 'show'])->name('protocols.show');
Route::get('/npa', [LegalActController::class, 'index'])->name('npa.index');
Route::get('/calculators', [CalculatorController::class, 'index'])->name('calculators.index');
Route::get('/calculators/{slug}', [CalculatorController::class, 'show'])->name('calculators.show');
Route::get('/updates', UpdatesController::class)->name('updates');
Route::get('/favorites', [FavoritesController::class, 'index'])->name('favorites');
Route::get('/favorites/cards', [FavoritesController::class, 'cards'])->name('favorites.cards');
Route::get('/more', [PageController::class, 'more'])->name('more');
Route::get('/sources', [PageController::class, 'sources'])->name('sources');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/disclaimer', [PageController::class, 'disclaimer'])->name('disclaimer');

// Техническая страница: состояние сервисов и справочников.
Route::get('/status', StatusController::class)->name('status');
