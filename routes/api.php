<?php

use App\Http\Controllers\FormFeedController;
use App\Http\Controllers\ModuleCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/modules', [ModuleCatalogController::class, 'modules'])
    ->name('modules');

Route::get('/module-features', [ModuleCatalogController::class, 'features'])
    ->name('module-features');

Route::get('/forms/{form}/feed', FormFeedController::class)
    ->where('form', '[0-9]{1,18}')
    ->middleware(['tenant.on:forms', 'throttle:form-feed'])
    ->name('forms.feed');

