<?php

use App\Http\Controllers\Manage\InstallerController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'manage/home')->name('home');

Route::resource('installers', InstallerController::class)->whereNumber('installer');
