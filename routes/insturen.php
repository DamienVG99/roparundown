<?php

use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Insturen en inbox".
Route::middleware('role:verslaggever')->prefix('insturen')->name('insturen.')->group(function () {
    Route::view('/', 'placeholder', ['title' => 'Item insturen', 'layout' => 'mobile'])->name('create');
});

Route::middleware('role:regie')->prefix('regie')->name('regie.')->group(function () {
    Route::view('/inbox', 'placeholder', ['title' => 'Inbox'])->name('inbox');
});
