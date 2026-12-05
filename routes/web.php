<?php

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

// Этап 1: временная страница статуса. На этапе 4 — главная по дизайну.
Route::get('/', StatusController::class)->name('home');
