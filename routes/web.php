<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
| Routes zijn per onderdeel opgesplitst, zodat elk onderdeel zijn eigen bestand heeft:
|   routes/beheer.php    vaste items, uursjablonen, gebruikers   (eindredactie)
|   routes/regie.php     rundown en inbellers                    (regie)
|   routes/schermen.php  redactie-tv, DJ, nieuwslezers           (studio)
|   routes/insturen.php  insturen en inbox                        (verslaggevers, regie)
|   routes/teamatlas.php  teamatlas                                (regie, redactie, verslaggevers)
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/l/{token}', [LoginController::class, 'magic'])->name('login.magic')->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', fn () => redirect(LoginController::homeFor(request()->user())))->name('home');

    require __DIR__.'/beheer.php';
    require __DIR__.'/regie.php';
    require __DIR__.'/schermen.php';
    require __DIR__.'/insturen.php';
    require __DIR__.'/teamatlas.php';
});
