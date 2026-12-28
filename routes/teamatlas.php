<?php

use App\Http\Controllers\TeamatlasLichtController;
use App\Http\Controllers\TeamEventExportController;
use App\Livewire\Teamatlas\Events;
use App\Livewire\Teamatlas\Inhoud;
use App\Livewire\Teamatlas\Overzicht;
use App\Livewire\Teamatlas\Pagina;
use App\Livewire\Teamatlas\Routes;
use App\Livewire\Teamatlas\TeamFormulier;
use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Teamatlas". De DJ en nieuwslezers hebben hier geen toegang.
Route::prefix('teams')->name('teams.')->group(function () {
    // Bewerken: redactie (de eindredactie mag overal bij).
    Route::middleware('role:redactie')->group(function () {
        Route::get('/beheer/routes', Routes::class)->name('routes');
        Route::get('/beheer/nieuw', TeamFormulier::class)->name('nieuw');
        Route::get('/{team}/bewerken', TeamFormulier::class)->whereNumber('team')->name('bewerken');
        Route::get('/{team}/inhoud', Inhoud::class)->whereNumber('team')->name('inhoud');
    });

    // Eventlijst over alle teams: regie en redactie (geen verslaggevers).
    Route::middleware('role:regie,redactie')->group(function () {
        Route::get('/events', Events::class)->name('events');
        Route::get('/events/export', TeamEventExportController::class)->name('events.export');
    });

    // Bekijken: regie, redactie en verslaggevers (die alleen hun eigen route zien).
    Route::middleware('role:regie,redactie,verslaggever')->group(function () {
        // Lichte weergave voor onderweg (telefoon, zwakke verbinding).
        Route::get('/licht', [TeamatlasLichtController::class, 'index'])->name('licht');
        Route::get('/licht/{team}', [TeamatlasLichtController::class, 'show'])->whereNumber('team')->name('licht.show');

        Route::get('/', Overzicht::class)->name('index');
        Route::get('/{team}', Pagina::class)->whereNumber('team')->name('show');
    });
});
