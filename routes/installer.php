<?php

use App\Http\Controllers\Installer\LeadController;
use App\Http\Controllers\Installer\TeamController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'installer/home')->name('home');

Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
Route::get('leads/{lead}', [LeadController::class, 'show'])->whereNumber('lead')->name('leads.show');
Route::patch('leads/{lead}/status', [LeadController::class, 'updateStatus'])->whereNumber('lead')->name('leads.status.update');

Route::middleware('portal:installer,admin')->group(function () {
    Route::resource('users', TeamController::class)
        ->except('show')
        ->parameters(['users' => 'member'])
        ->whereNumber('member');
});
