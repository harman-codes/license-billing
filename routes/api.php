<?php

use App\Http\Controllers\Api\ValidateLicenseController;
use Illuminate\Support\Facades\Route;

Route::post('/licenses/validate', ValidateLicenseController::class)
    ->middleware('throttle:60,1')
    ->name('licenses.validate');