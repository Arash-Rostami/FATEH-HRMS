<?php

use App\Http\Controllers\ModuleCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/modules', [ModuleCatalogController::class, 'modules'])
    ->name('modules');

Route::get('/module-features', [ModuleCatalogController::class, 'features'])
    ->name('module-features');

