<?php

use App\Livewire\Schermen\Dj;
use App\Livewire\Schermen\Nieuwslezer;
use App\Livewire\Schermen\Redactie;
use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Schermen voor redactie, DJ en nieuwslezers".
Route::prefix('scherm')->name('schermen.')->group(function () {
    Route::get('/redactie', Redactie::class)->middleware('role:redactie,regie,dj,nieuwslezer')->name('redactie');
    Route::get('/dj', Dj::class)->middleware('role:dj,regie')->name('dj');
    Route::get('/nieuws', Nieuwslezer::class)->middleware('role:nieuwslezer,regie')->name('nieuws');
});
