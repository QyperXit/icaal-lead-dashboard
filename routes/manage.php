<?php

use App\Http\Controllers\Manage\InstallerController;
use App\Http\Controllers\Manage\InstallerUserController;
use App\Http\Controllers\Manage\LeadAllocationController;
use App\Http\Controllers\Manage\LeadController;
use App\Http\Controllers\Manage\ManagerController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'manage/home')->name('home');

Route::resource('installers', InstallerController::class)->whereNumber('installer');

Route::resource('leads', LeadController::class)->whereNumber('lead');
Route::put('leads/{lead}/allocation', [LeadAllocationController::class, 'update'])->whereNumber('lead')->name('leads.allocation.update');
Route::delete('leads/{lead}/allocation', [LeadAllocationController::class, 'destroy'])->whereNumber('lead')->name('leads.allocation.destroy');

Route::middleware('portal:management,admin')->group(function () {
    Route::resource('users', ManagerController::class)
        ->except('show')
        ->parameters(['users' => 'manager'])
        ->whereNumber('manager');

    Route::resource('installers.users', InstallerUserController::class)
        ->except(['index', 'show'])
        ->scoped()
        ->whereNumber(['installer', 'user']);
});
