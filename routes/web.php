<?php

use App\Http\Controllers\PortalHomeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::get('dashboard', PortalHomeController::class)->middleware('auth')->name('dashboard');

require __DIR__.'/settings.php';
