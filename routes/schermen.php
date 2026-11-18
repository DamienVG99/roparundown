<?php

use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Schermen voor redactie, DJ en nieuwslezers".
Route::prefix('scherm')->name('schermen.')->group(function () {
    Route::view('/redactie', 'placeholder', ['title' => 'Redactiescherm'])->middleware('role:redactie,regie,dj,nieuwslezer')->name('redactie');
    Route::view('/dj', 'placeholder', ['title' => 'DJ-scherm'])->middleware('role:dj,regie')->name('dj');
    Route::view('/nieuws', 'placeholder', ['title' => 'Nieuwslezers'])->middleware('role:nieuwslezer,regie')->name('nieuws');
});
