<?php

use App\Http\Controllers\Installer\LeadController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'installer/home')->name('home');

Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
Route::get('leads/{lead}', [LeadController::class, 'show'])->whereNumber('lead')->name('leads.show');
Route::patch('leads/{lead}/status', [LeadController::class, 'updateStatus'])->whereNumber('lead')->name('leads.status.update');
