<?php

use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Uursjablonen en vaste items".
Route::middleware('role:eindredactie')->prefix('beheer')->name('beheer.')->group(function () {
    Route::view('/vaste-items', 'placeholder', ['title' => 'Vaste items'])->name('vaste-items');
    Route::view('/uursjablonen', 'placeholder', ['title' => 'Uursjablonen'])->name('uursjablonen');
    Route::view('/gebruikers', 'placeholder', ['title' => 'Gebruikers en verslaggevers'])->name('gebruikers');
});
