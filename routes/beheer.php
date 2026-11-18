<?php

use App\Livewire\Beheer\Gebruikers;
use App\Livewire\Beheer\Uitzending;
use App\Livewire\Beheer\Uursjablonen;
use App\Livewire\Beheer\VasteItems;
use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Uursjablonen en vaste items".
Route::middleware('role:eindredactie')->prefix('beheer')->name('beheer.')->group(function () {
    Route::get('/vaste-items', VasteItems::class)->name('vaste-items');
    Route::get('/uitzending', Uitzending::class)->name('uitzending');
    Route::get('/uursjablonen', Uursjablonen::class)->name('uursjablonen');
    Route::get('/gebruikers', Gebruikers::class)->name('gebruikers');
});
