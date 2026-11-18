<?php

use App\Livewire\Regie\Rundown;
use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Rundown voor de regie".
Route::middleware('role:regie')->prefix('regie')->name('regie.')->group(function () {
    Route::get('/rundown', Rundown::class)->name('rundown');
});
