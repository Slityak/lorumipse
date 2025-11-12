<?php

use Illuminate\Support\Facades\Route;
use Infrastructure\Http\Controllers\Api\TextGenerationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Lórum Ipse API endpoints
| Portolva a Python webapp/server.py-ból
|
*/

// Inicializáló szöveg generálása ("Lórum ipse..." kezdéssel)
Route::get('/generate/init', [TextGenerationController::class, 'generateInit']);

// További bekezdések generálása
Route::get('/generate', [TextGenerationController::class, 'generate']);
