
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\KamusController;

Route::get('/kamus', [KamusController::class, 'index']);

Route::get('/kamus/search', [KamusController::class, 'search']);

Route::get('/kamus/{id}', [KamusController::class, 'show']);
