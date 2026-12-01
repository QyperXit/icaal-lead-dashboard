<?php

use App\Http\Controllers\Api\IntakeLeadController;
use Illuminate\Support\Facades\Route;

Route::post('leads', IntakeLeadController::class)
    ->middleware(['throttle:intake', 'intake.key'])
    ->name('api.leads.store');
