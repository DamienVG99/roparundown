<?php

use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Rundown voor de regie".
Route::middleware('role:regie')->prefix('regie')->name('regie.')->group(function () {
    Route::view('/rundown', 'placeholder', ['title' => 'Rundown'])->name('rundown');
});
